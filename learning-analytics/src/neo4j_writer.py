from neo4j import GraphDatabase
from loguru import logger
import config
import json
from datetime import datetime

class Neo4jWriter:
    """Handles writing data to Neo4j"""

    def __init__(self):
        self.driver = None
        self.connect()
        self.setup_schema()

    def connect(self):
        """Connect to Neo4j database"""
        try:
            self.driver = GraphDatabase.driver(
                config.NEO4J_URI,
                auth=(config.NEO4J_USERNAME, config.NEO4J_PASSWORD)
            )
            logger.info("Connected to Neo4j successfully")
        except Exception as e:
            logger.error(f"Failed to connect to Neo4j: {str(e)}")
            raise

    def close(self):
        """Close the Neo4j connection"""
        if self.driver:
            self.driver.close()

    def setup_schema(self):
        """Create the Neo4j schema if it doesn't exist"""
        with self.driver.session() as session:
            # Create constraints for uniqueness
            constraints = [
                "CREATE CONSTRAINT student_id IF NOT EXISTS FOR (s:Student) REQUIRE s.id IS UNIQUE",
                "CREATE CONSTRAINT course_idea_id IF NOT EXISTS FOR (c:CourseIdea) REQUIRE c.id IS UNIQUE",
                "CREATE CONSTRAINT question_id IF NOT EXISTS FOR (q:Question) REQUIRE q.id IS UNIQUE",
                "CREATE CONSTRAINT weakness_pattern_id IF NOT EXISTS FOR (w:WeaknessPattern) REQUIRE w.id IS UNIQUE",
                "CREATE CONSTRAINT tenant_id IF NOT EXISTS FOR (t:Tenant) REQUIRE t.id IS UNIQUE",
                "CREATE CONSTRAINT raw_data_id IF NOT EXISTS FOR (r:RawData) REQUIRE r.id IS UNIQUE"
            ]

            for constraint in constraints:
                try:
                    session.run(constraint)
                except Exception as e:
                    logger.warning(f"Constraint already exists or error: {str(e)}")

            logger.info("Neo4j schema setup completed")

    def save_raw_data(self, tenant_id, data_type, data, processed=False, flagged=False):
        """
        Save raw data to Neo4j for batch processing

        Args:
            tenant_id: The tenant ID
            data_type: Type of data (table name)
            data: The raw data as a dictionary
            processed: Whether this data has been processed
            flagged: Whether this data has been flagged for review/special processing

        Returns:
            ID of the created/found raw data node, or None if failed
        """
        # Create a unique ID
        raw_id = f"{tenant_id}-{data_type}-{data.get('id', datetime.now().timestamp())}"

        try:
            with self.driver.session() as session:
                query = """
                MERGE (t:Tenant {id: $tenant_id})
                MERGE (r:RawData {id: $raw_id})
                ON CREATE SET
                    r.tenant_id = $tenant_id,
                    r.data_type = $data_type,
                    r.data = $data,
                    r.processed = $processed,
                    r.flagged = $flagged,
                    r.created_at = $created_at
                ON MATCH SET
                    r.data = $data,
                    r.updated_at = $created_at
                MERGE (r)-[:BELONGS_TO]->(t)
                RETURN r.id AS id
                """

                result = session.run(
                    query,
                    raw_id=raw_id,
                    tenant_id=tenant_id,
                    data_type=data_type,
                    data=json.dumps(data),
                    processed=processed,
                    flagged=flagged,
                    created_at=datetime.now().isoformat()
                )

                record = result.single()
                if record:
                    return record["id"]
                else:
                    logger.error(f"Failed to save/find raw data with ID {raw_id}")
                    return None

        except Exception as e:
            logger.error(f"Error saving raw data: {str(e)}")
            return None

    def mark_raw_data_processed(self, raw_id, processed=True):
        """
        Mark raw data as processed

        Args:
            raw_id: The raw data ID
            processed: Whether to mark as processed (True) or unprocessed (False)

        Returns:
            True if successful, False otherwise
        """
        try:
            with self.driver.session() as session:
                query = """
                MATCH (r:RawData {id: $raw_id})
                SET r.processed = $processed,
                    r.processed_at = $processed_at
                RETURN r.id
                """

                result = session.run(
                    query,
                    raw_id=raw_id,
                    processed=processed,
                    processed_at=datetime.now().isoformat() if processed else None
                )

                return result.single() is not None
        except Exception as e:
            logger.error(f"Error marking raw data as processed: {str(e)}")
            return False

    def flag_raw_data(self, raw_id, flagged=True, reason=None):
        """
        Flag raw data for special processing or review

        Args:
            raw_id: The raw data ID
            flagged: Whether to flag (True) or unflag (False)
            reason: Optional reason for flagging

        Returns:
            True if successful, False otherwise
        """
        try:
            with self.driver.session() as session:
                query = """
                MATCH (r:RawData {id: $raw_id})
                SET r.flagged = $flagged,
                    r.flag_reason = $reason,
                    r.flagged_at = $flagged_at
                RETURN r.id
                """

                result = session.run(
                    query,
                    raw_id=raw_id,
                    flagged=flagged,
                    reason=reason,
                    flagged_at=datetime.now().isoformat() if flagged else None
                )

                return result.single() is not None
        except Exception as e:
            logger.error(f"Error flagging raw data: {str(e)}")
            return False

    def get_unprocessed_raw_data(self, tenant_id=None, data_type=None, limit=100):
        """
        Get unprocessed raw data

        Args:
            tenant_id: Optional filter by tenant ID
            data_type: Optional filter by data type
            limit: Maximum number of records to return

        Returns:
            List of unprocessed raw data records
        """
        with self.driver.session() as session:
            where_clauses = ["r.processed = false"]
            params = {"limit": limit}

            if tenant_id:
                where_clauses.append("r.tenant_id = $tenant_id")
                params["tenant_id"] = tenant_id

            if data_type:
                where_clauses.append("r.data_type = $data_type")
                params["data_type"] = data_type

            where_clause = " AND ".join(where_clauses)

            query = f"""
            MATCH (r:RawData)
            WHERE {where_clause}
            RETURN r.id AS id, r.tenant_id AS tenant_id, r.data_type AS data_type,
                   r.data AS data, r.created_at AS created_at
            ORDER BY r.created_at
            LIMIT $limit
            """

            result = session.run(query, **params)

            records = []
            for record in result:
                data_str = record["data"]
                try:
                    data = json.loads(data_str)
                except:
                    data = data_str

                records.append({
                    "id": record["id"],
                    "tenant_id": record["tenant_id"],
                    "data_type": record["data_type"],
                    "data": data,
                    "created_at": record["created_at"]
                })

            return records

    def upsert_student(self, tenant_id, student_id, properties=None):
        """
        Create or update a Student node

        Args:
            tenant_id: The tenant ID
            student_id: The student ID
            properties: Additional properties for the node

        Returns:
            The student ID if successful, None if failed
        """
        if properties is None:
            properties = {}

        try:
            with self.driver.session() as session:
                query = """
                MERGE (t:Tenant {id: $tenant_id})
                MERGE (s:Student {id: $student_id, tenant_id: $tenant_id})
                ON CREATE SET s += $properties
                ON MATCH SET s += $properties
                MERGE (s)-[:BELONGS_TO]->(t)
                RETURN s.id
                """

                result = session.run(
                    query,
                    tenant_id=tenant_id,
                    student_id=student_id,
                    properties=properties
                )

                record = result.single()
                if record:
                    return record[0]
                else:
                    logger.error(f"Failed to upsert student {student_id} for tenant {tenant_id} - no result returned")
                    return student_id  # Return the student_id as fallback

        except Exception as e:
            logger.error(f"Error upserting student {student_id} for tenant {tenant_id}: {str(e)}")
            return student_id  # Return the student_id as fallback

    def upsert_course_idea(self, tenant_id, course_idea_id, properties=None):
        """
        Create or update a CourseIdea node

        Args:
            tenant_id: The tenant ID
            course_idea_id: The course idea ID
            properties: Additional properties for the node

        Returns:
            The course idea ID if successful, None if failed
        """
        if properties is None:
            properties = {}

        try:
            with self.driver.session() as session:
                query = """
                MERGE (t:Tenant {id: $tenant_id})
                MERGE (c:CourseIdea {id: $course_idea_id, tenant_id: $tenant_id})
                ON CREATE SET c += $properties
                ON MATCH SET c += $properties
                MERGE (c)-[:BELONGS_TO]->(t)
                RETURN c.id
                """

                result = session.run(
                    query,
                    tenant_id=tenant_id,
                    course_idea_id=course_idea_id,
                    properties=properties
                )

                record = result.single()
                if record:
                    return record[0]
                else:
                    logger.error(
                        f"Failed to upsert course idea {course_idea_id} for tenant {tenant_id} - no result returned")
                    return course_idea_id  # Return the course_idea_id as fallback

        except Exception as e:
            logger.error(f"Error upserting course idea {course_idea_id} for tenant {tenant_id}: {str(e)}")
            return course_idea_id  # Return the course_idea_id as fallback

    def upsert_question(self, tenant_id, question_id, course_idea_id, properties=None):
        """
        Create or update a Question node and its relationship to CourseIdea

        Args:
            tenant_id: The tenant ID
            question_id: The question ID
            course_idea_id: The related course idea ID
            properties: Additional properties for the node

        Returns:
            The question ID if successful, None if failed
        """
        if properties is None:
            properties = {}

        try:
            with self.driver.session() as session:
                query = """
                MERGE (t:Tenant {id: $tenant_id})
                MERGE (q:Question {id: $question_id, tenant_id: $tenant_id})
                ON CREATE SET q += $properties
                ON MATCH SET q += $properties
                MERGE (q)-[:BELONGS_TO]->(t)
                WITH q
                MATCH (c:CourseIdea {id: $course_idea_id, tenant_id: $tenant_id})
                MERGE (q)-[:BELONGS_TO_CONCEPT]->(c)
                RETURN q.id
                """

                result = session.run(
                    query,
                    tenant_id=tenant_id,
                    question_id=question_id,
                    course_idea_id=course_idea_id,
                    properties=properties
                )

                record = result.single()
                if record:
                    return record[0]
                else:
                    logger.error(f"Failed to upsert question {question_id} for tenant {tenant_id} - no result returned")
                    return question_id  # Return the question_id as fallback

        except Exception as e:
            logger.error(f"Error upserting question {question_id} for tenant {tenant_id}: {str(e)}")
            return question_id  # Return the question_id as fallback

    def record_student_answer(self, tenant_id, student_id, question_id, is_correct, time_taken=None, properties=None):
        """
        Record a student's answer to a question

        Args:
            tenant_id: The tenant ID
            student_id: The student ID
            question_id: The question ID
            is_correct: Whether the answer was correct
            time_taken: Time taken to answer in seconds
            properties: Additional properties for the relationship

        Returns:
            The number of attempts if successful, 1 as fallback if failed
        """
        if properties is None:
            properties = {}

        # Add is_correct and time_taken to properties
        properties['is_correct'] = is_correct
        if time_taken is not None:
            properties['time_taken'] = time_taken

        try:
            with self.driver.session() as session:
                query = """
                MATCH (s:Student {id: $student_id, tenant_id: $tenant_id})
                MATCH (q:Question {id: $question_id, tenant_id: $tenant_id})
                MERGE (s)-[a:ANSWERED]->(q)
                ON CREATE SET a += $properties, a.attempts = 1
                ON MATCH SET a += $properties, a.attempts = a.attempts + 1
                RETURN a.attempts
                """

                result = session.run(
                    query,
                    tenant_id=tenant_id,
                    student_id=student_id,
                    question_id=question_id,
                    properties=properties
                )

                record = result.single()
                if record:
                    return record[0]
                else:
                    logger.error(
                        f"Failed to record answer for student {student_id}, question {question_id} for tenant {tenant_id} - no result returned")
                    return 1  # Return 1 as fallback (first attempt)

        except Exception as e:
            logger.error(
                f"Error recording student answer for student {student_id}, question {question_id} for tenant {tenant_id}: {str(e)}")
            return 1  # Return 1 as fallback (first attempt)

    def record_weakness_pattern(self, pattern_id, tenant_id, course_idea_ids, student_ids, severity, description, recommendations=None):
        """
        Record a weakness pattern identified by the model

        Args:
            pattern_id: Unique identifier for the pattern
            tenant_id: The tenant ID
            course_idea_ids: List of course ideas in this pattern
            student_ids: List of students with this weakness pattern
            severity: Severity score (1-10)
            description: Human-readable description of the pattern
            recommendations: List of recommendations for addressing the weakness
        """
        if recommendations is None:
            recommendations = []

        properties = {
            'severity': severity,
            'description': description,
            'recommendations': recommendations,
            'created_at': timestamp(),
            'tenant_id': tenant_id
        }

        with self.driver.session() as session:
            # Create the pattern node
            query1 = """
            MERGE (w:WeaknessPattern {id: $pattern_id})
            ON CREATE SET w += $properties
            ON MATCH SET w += $properties
            RETURN w.id
            """

            session.run(
                query1,
                pattern_id=pattern_id,
                properties=properties
            )

            # Connect to course ideas
            query2 = """
            MATCH (w:WeaknessPattern {id: $pattern_id})
            MATCH (c:CourseIdea)
            WHERE c.id IN $course_idea_ids AND c.tenant_id = $tenant_id
            MERGE (w)-[r:INVOLVES_CONCEPT]->(c)
            RETURN count(r)
            """

            session.run(
                query2,
                pattern_id=pattern_id,
                course_idea_ids=course_idea_ids,
                tenant_id=tenant_id
            )

            # Connect to students
            query3 = """
            MATCH (w:WeaknessPattern {id: $pattern_id})
            MATCH (s:Student)
            WHERE s.id IN $student_ids AND s.tenant_id = $tenant_id
            MERGE (s)-[h:HAS_WEAKNESS]->(w)
            RETURN count(h)
            """

            session.run(
                query3,
                pattern_id=pattern_id,
                student_ids=student_ids,
                tenant_id=tenant_id
            )

            return pattern_id

def timestamp():
    """Get current timestamp in ISO format"""
    from datetime import datetime
    return datetime.now().isoformat()
