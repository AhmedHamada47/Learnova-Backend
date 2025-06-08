"""
Neo4j Client Service for Data Storage
"""

from typing import Dict, List, Optional, Any
from neo4j import GraphDatabase, AsyncGraphDatabase
from neo4j.exceptions import Neo4jError, ServiceUnavailable
from loguru import logger
import time
from datetime import datetime
import asyncio
import json

from config.config import settings


class Neo4jClient:
    """Client for interacting with Neo4j database"""

    def __init__(self):
        self.driver = None
        self.async_driver = None
        self.initialize_driver()
        self._ensure_constraints()
        logger.info("Neo4jClient initialized with constraints ensured")


    def initialize_driver(self):
        """Initialize Neo4j driver with retry logic"""
        max_retries = 10  # Increased from 5
        retry_delay = 5

        for attempt in range(max_retries):
            try:
                # Initialize synchronous driver
                self.driver = GraphDatabase.driver(
                    settings.neo4j.uri,
                    auth=(settings.neo4j.username, settings.neo4j.password),
                    max_connection_lifetime=settings.neo4j.max_connection_lifetime,
                    max_connection_pool_size=settings.neo4j.max_connection_pool_size,
                    database=settings.neo4j.database
                )

                # Verify connection
                with self.driver.session() as session:
                    result = session.run("RETURN 1 as test")
                    test_result = result.single()
                    if test_result is None or test_result['test'] != 1:
                        raise Exception("Neo4j connection test failed")

                logger.info(f"Neo4j driver initialized successfully on attempt {attempt + 1}")
                logger.info(f"Connected to Neo4j at {settings.neo4j.uri} with database '{settings.neo4j.database}'")

                # Initialize async driver
                self.async_driver = AsyncGraphDatabase.driver(
                    settings.neo4j.uri,
                    auth=(settings.neo4j.username, settings.neo4j.password),
                    max_connection_lifetime=settings.neo4j.max_connection_lifetime,
                    max_connection_pool_size=settings.neo4j.max_connection_pool_size,
                    database=settings.neo4j.database
                )

                return

            except ServiceUnavailable as e:
                logger.error(f"Neo4j service unavailable on attempt {attempt + 1}/{max_retries}: {str(e)}")
                if attempt < max_retries - 1:
                    logger.info(f"Retrying in {retry_delay} seconds...")
                    time.sleep(retry_delay)
                else:
                    logger.error(f"Failed to connect to Neo4j at {settings.neo4j.uri} after {max_retries} attempts")
                    logger.error("Please check if Neo4j service is running and accessible")
                    raise Exception(f"Neo4j connection failed after {max_retries} attempts: {str(e)}")

            except Exception as e:
                logger.error(f"Failed to initialize Neo4j driver on attempt {attempt + 1}/{max_retries}: {str(e)}")
                logger.error(f"Connection details - URI: {settings.neo4j.uri}, Username: {settings.neo4j.username}, Database: {settings.neo4j.database}")
                if attempt < max_retries - 1:
                    logger.info(f"Retrying in {retry_delay} seconds...")
                    time.sleep(retry_delay)
                else:
                    logger.error(f"All Neo4j connection attempts failed. Last error: {str(e)}")
                    raise Exception(f"Neo4j initialization failed after {max_retries} attempts: {str(e)}")

    def _ensure_constraints(self):
        """Create unique constraints for deduplication"""
        constraints = [
            # Raw event constraints
            "CREATE CONSTRAINT IF NOT EXISTS FOR (e:Event) REQUIRE (e.tenant_id, e.entity_id, e.entity_type) IS UNIQUE",

            # Student constraints
            "CREATE CONSTRAINT IF NOT EXISTS FOR (s:Student) REQUIRE (s.tenant_id, s.user_id) IS UNIQUE",

            # Course idea constraints
            "CREATE CONSTRAINT IF NOT EXISTS FOR (ci:CourseIdea) REQUIRE (ci.tenant_id, ci.course_idea_id) IS UNIQUE",

            # Question constraints
            "CREATE CONSTRAINT IF NOT EXISTS FOR (q:Question) REQUIRE (q.tenant_id, q.question_id) IS UNIQUE",

            # Performance constraints
            "CREATE CONSTRAINT IF NOT EXISTS FOR (p:Performance) REQUIRE (p.tenant_id, p.student_id, p.exam_id) IS UNIQUE",

            # Weakness pattern constraints
            "CREATE CONSTRAINT IF NOT EXISTS FOR (wp:WeaknessPattern) REQUIRE (wp.pattern_id) IS UNIQUE",

            # Quiz recommendation constraints
            "CREATE CONSTRAINT IF NOT EXISTS FOR (qr:QuizRecommendation) REQUIRE (qr.recommendation_id) IS UNIQUE"
        ]

        with self.driver.session() as session:
            for constraint in constraints:
                try:
                    session.run(constraint)
                    logger.debug(f"Ensured constraint: {constraint[:50]}...")
                except Neo4jError as e:
                    if "already exists" not in str(e):
                        logger.error(f"Error creating constraint: {str(e)}")
    
    def _extract_entity_id(self, table_name: str, event_data: Dict[str, Any]) -> Optional[str]:
        """Extract entity ID with robust field detection for different table types"""
        # Define possible ID fields for each table type
        id_field_mappings = {
            'users': ['id', 'user_id'],
            'questions': ['id', 'question_id'], 
            'course_ideas': ['id', 'course_idea_id'],
            'online_passed_exams': ['id', 'exam_id', 'passed_exam_id'],
            'online_exam_student_answers': ['id', 'answer_id', 'student_answer_id', 'exam_answer_id'],
            'choices': ['id', 'choice_id']
        }
        
        # Get possible field names for this table
        possible_fields = id_field_mappings.get(table_name, ['id'])
        
        # Try each possible field until we find one with a value
        for field_name in possible_fields:
            entity_id = event_data.get(field_name)
            if entity_id is not None:
                # Convert to string to ensure consistency
                return str(entity_id)
        
        return None

    def store_raw_event(self, event_data: Dict[str, Any]) -> bool:
        """
        Store raw CDC event with deduplication

        Args:
            event_data: CDC event data with metadata

        Returns:
            bool: True if stored successfully
        """
        try:
            with self.driver.session() as session:
                # Extract metadata
                tenant_id = event_data.get('_tenant_id')
                table_name = event_data.get('_table')
                operation = event_data.get('_op', 'unknown')
                timestamp = event_data.get('_ts_ms', int(time.time() * 1000))

                # Determine entity ID based on table with robust field detection
                entity_id = self._extract_entity_id(table_name, event_data)

                if not entity_id:
                    logger.warning(f"No entity ID found in event data for table {table_name}")
                    # Debug: Log the actual event data structure to understand the format
                    logger.debug(f"Event data keys: {list(event_data.keys())}")
                    # Show first few fields with their values
                    sample_data = {k: v for k, v in list(event_data.items())[:8] if not k.startswith('_')}
                    logger.debug(f"Event data sample (non-meta fields): {sample_data}")
                    return False

                # Use MERGE to prevent duplicates
                query = """
                MERGE (e:Event {
                    tenant_id: $tenant_id,
                    entity_id: $entity_id,
                    entity_type: $entity_type
                })
                SET e.operation = $operation,
                    e.timestamp = $timestamp,
                    e.data = $data,
                    e.updated_at = datetime()
                RETURN e
                """

                result = session.run(
                    query,
                    tenant_id=str(tenant_id),
                    entity_id=str(entity_id),
                    entity_type=table_name,
                    operation=operation,
                    timestamp=timestamp,
                    data=json.dumps(event_data)
                )

                # Process specific entity types
                if operation in ['c', 'u', 'r']:  # Create, Update, or Read
                    self._process_entity(session, tenant_id, table_name, event_data)

                return result.single() is not None

        except Exception as e:
            logger.error(f"Error storing raw event: {str(e)}")
            return False

    def _process_entity(self, session, tenant_id: str, table_name: str, data: Dict[str, Any]):
        """Process specific entity types"""
        try:
            if table_name == 'users' and data.get('type') == 'student':
                self._process_student(session, tenant_id, data)
            elif table_name == 'course_ideas':
                self._process_course_idea(session, tenant_id, data)
            elif table_name == 'questions':
                self._process_question(session, tenant_id, data)
            elif table_name == 'online_passed_exams':
                self._process_exam_result(session, tenant_id, data)
            elif table_name == 'online_exam_student_answers':
                self._process_student_answer(session, tenant_id, data)
            elif table_name == 'choices':
                self._process_choice(session, tenant_id, data)
        except Exception as e:
            logger.error(f"Error processing entity {table_name}: {str(e)}")

    def _process_student(self, session, tenant_id: str, data: Dict[str, Any]):
        """Process student entity"""
        query = """
        MERGE (s:Student {tenant_id: $tenant_id, user_id: $user_id})
        SET s.name = $name,
            s.email = $email,
            s.created_at = $created_at,
            s.updated_at = datetime()
        """

        session.run(
            query,
            tenant_id=str(tenant_id),
            user_id=str(data.get('id')),
            name=data.get('name'),
            email=data.get('email'),
            created_at=data.get('created_at', datetime.now().isoformat())
        )

    def _process_course_idea(self, session, tenant_id: str, data: Dict[str, Any]):
        """Process course idea entity"""
        query = """
        MERGE (ci:CourseIdea {tenant_id: $tenant_id, course_idea_id: $course_idea_id})
        SET ci.name = $name,
            ci.course_id = $course_id,
            ci.order = $order,
            ci.updated_at = datetime()
        """

        session.run(
            query,
            tenant_id=str(tenant_id),
            course_idea_id=str(data.get('id')),
            name=data.get('name'),
            course_id=str(data.get('course_id')),
            order=data.get('order', 0)
        )

    def _process_question(self, session, tenant_id: str, data: Dict[str, Any]):
        """Process question entity"""
        query = """
        MERGE (q:Question {tenant_id: $tenant_id, question_id: $question_id})
        SET q.name = $name,
            q.hardness = $hardness,
            q.course_idea_id = $course_idea_id,
            q.type = $type,
            q.updated_at = datetime()
        """

        session.run(
            query,
            tenant_id=str(tenant_id),
            question_id=str(data.get('id')),
            name=data.get('name'),
            hardness=data.get('hardness', 1),
            course_idea_id=str(data.get('course_idea_id')),
            type=data.get('type')
        )

        # Create relationship to course idea
        rel_query = """
        MATCH (q:Question {tenant_id: $tenant_id, question_id: $question_id})
        MATCH (ci:CourseIdea {tenant_id: $tenant_id, course_idea_id: $course_idea_id})
        MERGE (q)-[:BELONGS_TO]->(ci)
        """

        session.run(
            rel_query,
            tenant_id=str(tenant_id),
            question_id=str(data.get('id')),
            course_idea_id=str(data.get('course_idea_id'))
        )

    def _process_exam_result(self, session, tenant_id: str, data: Dict[str, Any]):
        """Process exam result (performance data)"""
        query = """
        MERGE (p:Performance {
            tenant_id: $tenant_id,
            student_id: $student_id,
            exam_id: $exam_id
        })
        SET p.percentage = $percentage,
            p.is_finished = $is_finished,
            p.start_at = $start_at,
            p.end_at = $end_at,
            p.updated_at = datetime()
        """

        session.run(
            query,
            tenant_id=str(tenant_id),
            student_id=str(data.get('user_id')),
            exam_id=str(data.get('online_exam_id')),
            percentage=data.get('student_percentage', 0),
            is_finished=data.get('is_finished', False),
            start_at=data.get('start_at'),
            end_at=data.get('end_at')
        )

        # Create relationship to student
        rel_query = """
        MATCH (p:Performance {
            tenant_id: $tenant_id,
            student_id: $student_id,
            exam_id: $exam_id
        })
        MATCH (s:Student {tenant_id: $tenant_id, user_id: $student_id})
        MERGE (s)-[:TOOK_EXAM]->(p)
        """

        session.run(
            rel_query,
            tenant_id=str(tenant_id),
            student_id=str(data.get('user_id')),
            exam_id=str(data.get('online_exam_id'))
        )

    def _process_student_answer(self, session, tenant_id: str, data: Dict[str, Any]):
        """Process student answer (detailed performance data)"""
        # Store the answer record
        query = """
        MERGE (sa:StudentAnswer {
            tenant_id: $tenant_id,
            answer_id: $answer_id
        })
        SET sa.student_id = $student_id,
            sa.question_id = $question_id,
            sa.exam_session_id = $exam_session_id,
            sa.is_correct = $is_correct,
            sa.time_taken = $time_taken,
            sa.answer_content = $answer_content,
            sa.student_awarded_mark = $student_awarded_mark,
            sa.max_question_mark = $max_question_mark,
            sa.created_at = $created_at,
            sa.updated_at = datetime()
        """

        session.run(
            query,
            tenant_id=str(tenant_id),
            answer_id=str(data.get('id')),
            student_id=str(data.get('user_id')),
            question_id=str(data.get('question_id')),
            exam_session_id=str(data.get('online_passed_exam_id')),
            is_correct=data.get('is_correct', False),
            time_taken=data.get('time_taken_to_answer', 0),
            answer_content=json.dumps(data.get('answer', [])),
            student_awarded_mark=data.get('student_awarded_mark', 0),
            max_question_mark=data.get('max_question_mark', 1),
            created_at=data.get('created_at', datetime.now().isoformat())
        )

        # Create relationships
        rel_queries = [
            # Student answered question
            """
            MATCH (sa:StudentAnswer {tenant_id: $tenant_id, answer_id: $answer_id})
            MATCH (s:Student {tenant_id: $tenant_id, user_id: $student_id})
            MATCH (q:Question {tenant_id: $tenant_id, question_id: $question_id})
            MERGE (s)-[:ANSWERED {is_correct: $is_correct, time_taken: $time_taken}]->(q)
            """,
            # Answer belongs to exam session
            """
            MATCH (sa:StudentAnswer {tenant_id: $tenant_id, answer_id: $answer_id})
            MATCH (p:Performance {tenant_id: $tenant_id, exam_id: $exam_session_id})
            MERGE (sa)-[:PART_OF]->(p)
            """
        ]

        for rel_query in rel_queries:
            try:
                session.run(
                    rel_query,
                    tenant_id=str(tenant_id),
                    answer_id=str(data.get('id')),
                    student_id=str(data.get('user_id')),
                    question_id=str(data.get('question_id')),
                    exam_session_id=str(data.get('online_passed_exam_id')),
                    is_correct=data.get('is_correct', False),
                    time_taken=data.get('time_taken_to_answer', 0)
                )
            except Exception as e:
                logger.warning(f"Error creating relationship: {str(e)}")

    def _process_choice(self, session, tenant_id: str, data: Dict[str, Any]):
        """Process question choice"""
        query = """
        MERGE (c:Choice {tenant_id: $tenant_id, choice_id: $choice_id})
        SET c.text = $text,
            c.is_correct = $is_correct,
            c.question_id = $question_id,
            c.order = $order,
            c.updated_at = datetime()
        """

        session.run(
            query,
            tenant_id=str(tenant_id),
            choice_id=str(data.get('id')),
            text=data.get('text'),
            is_correct=data.get('is_correct', False),
            question_id=str(data.get('question_id')),
            order=data.get('order', 0)
        )

        # Create relationship to question
        rel_query = """
        MATCH (c:Choice {tenant_id: $tenant_id, choice_id: $choice_id})
        MATCH (q:Question {tenant_id: $tenant_id, question_id: $question_id})
        MERGE (c)-[:CHOICE_FOR]->(q)
        """

        session.run(
            rel_query,
            tenant_id=str(tenant_id),
            choice_id=str(data.get('id')),
            question_id=str(data.get('question_id'))
        )

    def store_student_features(self, tenant_id: str, student_id: str, features: Dict[str, Any]):
        """Store processed student features"""
        try:
            with self.driver.session() as session:
                query = """
                MATCH (s:Student {tenant_id: $tenant_id, user_id: $student_id})
                SET s.features = $features,
                    s.features_updated_at = datetime()
                RETURN s
                """

                result = session.run(
                    query,
                    tenant_id=str(tenant_id),
                    student_id=str(student_id),
                    features=features
                )

                return result.single() is not None

        except Exception as e:
            logger.error(f"Error storing student features: {str(e)}")
            return False

    def store_weakness_patterns(self, patterns: List[Dict[str, Any]]):
        """Store identified weakness patterns"""
        try:
            with self.driver.session() as session:
                for pattern in patterns:
                    query = """
                    MERGE (wp:WeaknessPattern {pattern_id: $pattern_id})
                    SET wp.cluster = $cluster,
                        wp.student_count = $student_count,
                        wp.weak_course_ideas = $weak_course_ideas,
                        wp.severity = $severity,
                        wp.description = $description,
                        wp.recommendations = $recommendations,
                        wp.updated_at = datetime()
                    """

                    session.run(
                        query,
                        pattern_id=pattern['pattern_id'],
                        cluster=pattern['cluster'],
                        student_count=pattern['student_count'],
                        weak_course_ideas=pattern['weak_course_ideas'],
                        severity=pattern['severity'],
                        description=pattern['description'],
                        recommendations=pattern['recommendations']
                    )

                    # Link students to pattern
                    for student_id in pattern['student_ids']:
                        link_query = """
                        MATCH (s:Student {user_id: $student_id})
                        MATCH (wp:WeaknessPattern {pattern_id: $pattern_id})
                        MERGE (s)-[:HAS_WEAKNESS]->(wp)
                        """

                        session.run(
                            link_query,
                            student_id=str(student_id),
                            pattern_id=pattern['pattern_id']
                        )

                return True

        except Exception as e:
            logger.error(f"Error storing weakness patterns: {str(e)}")
            return False

    def store_quiz_recommendation(self, recommendation: Dict[str, Any]):
        """Store quiz recommendation"""
        try:
            with self.driver.session() as session:
                query = """
                MERGE (qr:QuizRecommendation {recommendation_id: $recommendation_id})
                SET qr.student_id = $student_id,
                    qr.course_id = $course_id,
                    qr.questions = $questions,
                    qr.estimated_time = $estimated_time,
                    qr.focus_areas = $focus_areas,
                    qr.reasoning = $reasoning,
                    qr.created_at = datetime()
                RETURN qr
                """

                result = session.run(
                    query,
                    recommendation_id=recommendation['recommendation_id'],
                    student_id=recommendation['student_id'],
                    course_id=recommendation['course_id'],
                    questions=json.dumps(recommendation['questions']),
                    estimated_time=recommendation['estimated_completion_time_minutes'],
                    focus_areas=recommendation['focus_areas'],
                    reasoning=recommendation['recommendation_reasoning']
                )

                # Link to student
                link_query = """
                MATCH (qr:QuizRecommendation {recommendation_id: $recommendation_id})
                MATCH (s:Student {user_id: $student_id})
                MERGE (s)-[:RECEIVED_RECOMMENDATION]->(qr)
                """

                session.run(
                    link_query,
                    recommendation_id=recommendation['recommendation_id'],
                    student_id=recommendation['student_id']
                )

                return result.single() is not None

        except Exception as e:
            logger.error(f"Error storing quiz recommendation: {str(e)}")
            return False

    def get_student_performance_data(self, tenant_id: str, student_id: str) -> Dict[str, Any]:
        """Get student performance data for ML processing"""
        try:
            with self.driver.session() as session:
                query = """
                MATCH (s:Student {tenant_id: $tenant_id, user_id: $student_id})
                OPTIONAL MATCH (s)-[:TOOK_EXAM]->(p:Performance)
                OPTIONAL MATCH (p)-[:FOR_QUESTION]->(q:Question)-[:BELONGS_TO]->(ci:CourseIdea)
                RETURN s, collect(DISTINCT p) as performances,
                       collect(DISTINCT {question: q, course_idea: ci}) as question_data
                """

                result = session.run(
                    query,
                    tenant_id=str(tenant_id),
                    student_id=str(student_id)
                )

                record = result.single()
                if record:
                    return {
                        'student': dict(record['s']),
                        'performances': [dict(p) for p in record['performances']],
                        'question_data': record['question_data']
                    }

                return None

        except Exception as e:
            logger.error(f"Error getting student performance data: {str(e)}")
            return None

    def get_all_students_performance(self, tenant_id: str, course_id: Optional[str] = None) -> List[Dict[str, Any]]:
        """Get all students' performance data for a tenant, optionally filtered by course"""
        try:
            with self.driver.session() as session:
                # Build query with optional course filter
                course_filter = ""
                if course_id:
                    course_filter = "WHERE ci.course_id = $course_id"
                
                query = f"""
                MATCH (s:Student {{tenant_id: $tenant_id}})
                MATCH (s)-[:ANSWERED]->(q:Question)-[:BELONGS_TO]->(ci:CourseIdea)
                {course_filter}
                OPTIONAL MATCH (s)-[ans:ANSWERED]->(q)
                WITH s.user_id as student_id,
                     ci.course_idea_id as course_idea_id,
                     ci.name as course_idea_name,
                     ci.course_id as course_id,
                     avg(CASE WHEN ans.is_correct THEN 100.0 ELSE 0.0 END) as avg_score,
                     count(ans) as total_answers
                RETURN student_id,
                       collect({{
                           course_idea_id: course_idea_id,
                           course_idea_name: course_idea_name,
                           course_id: course_id,
                           percentage: avg_score,
                           total_answers: total_answers,
                           question_hardness: 1,
                           exam_id: null
                       }}) as performance_data
                """

                params = {"tenant_id": str(tenant_id)}
                if course_id:
                    params["course_id"] = str(course_id)
                
                result = session.run(query, **params)
                return [dict(record) for record in result]

        except Exception as e:
            logger.error(f"Error getting all students performance: {str(e)}")
            return []

    def get_weakness_patterns(self, tenant_id: Optional[str] = None, severity_min: Optional[int] = None, limit: int = 10) -> List[Dict[str, Any]]:
        """Get weakness patterns with optional filtering"""
        try:
            with self.driver.session() as session:
                # Build query with optional filters
                where_conditions = []
                if tenant_id:
                    # Note: WeaknessPattern doesn't have tenant_id in current schema
                    # This would need to be added if tenant isolation is required
                    pass
                
                if severity_min:
                    where_conditions.append("wp.severity >= $severity_min")
                
                where_clause = ""
                if where_conditions:
                    where_clause = "WHERE " + " AND ".join(where_conditions)
                
                query = f"""
                MATCH (wp:WeaknessPattern)
                {where_clause}
                RETURN wp
                ORDER BY wp.severity DESC, wp.updated_at DESC
                LIMIT $limit
                """
                
                params = {"limit": limit}
                if severity_min:
                    params["severity_min"] = severity_min
                
                result = session.run(query, **params)
                
                patterns = []
                for record in result:
                    wp = record['wp']
                    pattern = {
                        'pattern_id': wp.get('pattern_id'),
                        'cluster': wp.get('cluster'),
                        'student_count': wp.get('student_count'),
                        'severity': wp.get('severity'),
                        'description': wp.get('description'),
                        'weak_course_ideas': wp.get('weak_course_ideas', []),
                        'recommendations': wp.get('recommendations', []),
                        'flagged': wp.get('severity', 0) >= 7,  # Auto-flag high severity
                        'updated_at': wp.get('updated_at')
                    }
                    patterns.append(pattern)
                
                return patterns
                
        except Exception as e:
            logger.error(f"Error retrieving weakness patterns: {str(e)}")
            return []

    def close(self):
        """Close database connections"""
        if self.driver:
            self.driver.close()
        if self.async_driver:
            self.async_driver.close()


# Export the Neo4j client
__all__ = ["Neo4jClient"]
