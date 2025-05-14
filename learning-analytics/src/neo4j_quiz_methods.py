from loguru import logger
from datetime import datetime
import json
import uuid

class QuizMethods:
    """Methods for handling quiz data in Neo4j"""
    
    def __init__(self, neo4j_writer):
        """
        Initialize with a Neo4j writer
        
        Args:
            neo4j_writer: Neo4j writer instance
        """
        self.neo4j_writer = neo4j_writer
    
    def record_quiz_recommendation(self, recommendation):
        """
        Record a quiz recommendation in Neo4j
        
        Args:
            recommendation: Quiz recommendation object
            
        Returns:
            ID of the created quiz node
        """
        try:
            # Extract data
            quiz_id = recommendation['request_id']
            tenant_id = recommendation['tenant_id']
            student_id = recommendation['student_id']
            quiz_data = recommendation['quiz_recommendation']
            recommended_questions = recommendation['recommended_questions']
            
            # Store quiz with basic properties
            quiz_properties = {
                'title': quiz_data['title'],
                'description': quiz_data['description'],
                'estimated_duration': quiz_data['estimated_duration_minutes'],
                'difficulty_level': quiz_data['difficulty_level'],
                'created_at': recommendation['timestamp'],
                'status': 'recommended',  # 'recommended', 'started', 'completed'
                'tenant_id': tenant_id
            }
            
            # Create the quiz node in Neo4j
            with self.neo4j_writer.driver.session() as session:
                # Create quiz node
                query1 = """
                MERGE (t:Tenant {id: $tenant_id})
                CREATE (q:Quiz {id: $quiz_id})
                SET q += $properties
                SET q.tenant_id = $tenant_id
                MERGE (q)-[:BELONGS_TO]->(t)
                RETURN q.id
                """
                
                session.run(
                    query1,
                    quiz_id=quiz_id,
                    tenant_id=tenant_id,
                    properties=quiz_properties
                )
                
                # Connect to student
                query2 = """
                MATCH (q:Quiz {id: $quiz_id})
                MATCH (s:Student {id: $student_id, tenant_id: $tenant_id})
                MERGE (q)-[:RECOMMENDED_FOR]->(s)
                RETURN s.id
                """
                
                session.run(
                    query2,
                    quiz_id=quiz_id,
                    tenant_id=tenant_id,
                    student_id=student_id
                )
                
                # Add recommended questions
                for question in recommended_questions:
                    question_id = question['question_id']
                    concept_id = question['concept_id']
                    order = question['order']
                    
                    # Store question relationship with properties
                    query3 = """
                    MATCH (q:Quiz {id: $quiz_id})
                    MATCH (qu:Question {id: $question_id, tenant_id: $tenant_id})
                    MERGE (q)-[r:INCLUDES]->(qu)
                    SET r.order = $order,
                        r.difficulty = $difficulty,
                        r.selection_reason = $selection_reason,
                        r.time_estimate = $time_estimate
                    RETURN qu.id
                    """
                    
                    session.run(
                        query3,
                        quiz_id=quiz_id,
                        tenant_id=tenant_id,
                        question_id=question_id,
                        order=order,
                        difficulty=question.get('difficulty_for_student', 'medium'),
                        selection_reason=json.dumps(question.get('selection_reason', {})),
                        time_estimate=question.get('time_estimate_seconds', 120)
                    )
                    
                # Connect to target concepts
                for concept in quiz_data.get('target_concepts', []):
                    concept_id = concept['id']
                    
                    query4 = """
                    MATCH (q:Quiz {id: $quiz_id})
                    MATCH (c:CourseIdea {id: $concept_id, tenant_id: $tenant_id})
                    MERGE (q)-[r:TARGETS_CONCEPT]->(c)
                    SET r.mastery_level = $mastery_level,
                        r.target_improvement = $target_improvement
                    RETURN c.id
                    """
                    
                    session.run(
                        query4,
                        quiz_id=quiz_id,
                        tenant_id=tenant_id,
                        concept_id=concept_id,
                        mastery_level=concept.get('mastery_level', 0.5),
                        target_improvement=concept.get('target_improvement', 0.1)
                    )
            
            logger.info(f"Recorded quiz recommendation {quiz_id} for student {student_id}")
            return quiz_id
            
        except Exception as e:
            logger.error(f"Error recording quiz recommendation: {str(e)}")
            raise
    
    def record_quiz_results(self, quiz_id, tenant_id, student_id, question_results):
        """
        Record quiz results in Neo4j
        
        Args:
            quiz_id: ID of the quiz
            tenant_id: ID of the tenant
            student_id: ID of the student
            question_results: List of question results
            
        Returns:
            True if successful
        """
        try:
            # Update quiz status
            with self.neo4j_writer.driver.session() as session:
                # Mark quiz as completed
                query1 = """
                MATCH (q:Quiz {id: $quiz_id, tenant_id: $tenant_id})
                SET q.status = 'completed',
                    q.completed_at = $completed_at
                RETURN q.id
                """
                
                session.run(
                    query1,
                    quiz_id=quiz_id,
                    tenant_id=tenant_id,
                    completed_at=datetime.now().isoformat()
                )
                
                # Calculate overall score
                correct_count = sum(1 for result in question_results if result.get('is_correct', False))
                score = correct_count / len(question_results) if question_results else 0
                
                # Record the attempt
                query2 = """
                MATCH (q:Quiz {id: $quiz_id})
                MATCH (s:Student {id: $student_id, tenant_id: $tenant_id})
                MERGE (s)-[a:ATTEMPTED]->(q)
                SET a.score = $score,
                    a.completed_at = $completed_at,
                    a.total_time = $total_time
                RETURN a.score
                """
                
                session.run(
                    query2,
                    quiz_id=quiz_id,
                    tenant_id=tenant_id,
                    student_id=student_id,
                    score=score,
                    completed_at=datetime.now().isoformat(),
                    total_time=sum(result.get('time_taken_seconds', 0) for result in question_results)
                )
                
                # Record individual question answers
                for result in question_results:
                    question_id = result['question_id']
                    is_correct = result.get('is_correct', False)
                    time_taken = result.get('time_taken_seconds', 0)
                    
                    # Record the answer
                    self.neo4j_writer.record_student_answer(
                        tenant_id=tenant_id,
                        student_id=student_id,
                        question_id=question_id,
                        is_correct=is_correct,
                        time_taken=time_taken,
                        properties={
                            'quiz_id': quiz_id,
                            'answer': json.dumps(result.get('student_answer', ''))
                        }
                    )
            
            logger.info(f"Recorded quiz results for quiz {quiz_id}, student {student_id}")
            return True
            
        except Exception as e:
            logger.error(f"Error recording quiz results: {str(e)}")
            raise
    
    def get_questions_for_recommendation(self, tenant_id, student_id=None, limit=100):
        """
        Get questions available for recommendation
        
        Args:
            tenant_id: ID of the tenant
            student_id: Optional student ID to filter questions by
            limit: Maximum number of questions to return
            
        Returns:
            DataFrame-compatible list of question dictionaries
        """
        try:
            with self.neo4j_writer.driver.session() as session:
                # Query to get questions with their concepts
                query = """
                MATCH (q:Question {tenant_id: $tenant_id})
                MATCH (q)-[:BELONGS_TO_CONCEPT]->(c:CourseIdea)
                RETURN q.id as question_id, 
                       c.id as concept_id,
                       q.hardness as difficulty
                LIMIT $limit
                """
                
                result = session.run(
                    query,
                    tenant_id=tenant_id,
                    limit=limit
                )
                
                questions = []
                for record in result:
                    questions.append({
                        'question_id': record['question_id'],
                        'concept_id': record['concept_id'],
                        'difficulty': record['difficulty'] if record['difficulty'] is not None else 2
                    })
                
                return questions
                
        except Exception as e:
            logger.error(f"Error getting questions for recommendation: {str(e)}")
            return []
    
    def get_student_performance(self, tenant_id, student_id):
        """
        Get student performance data for quiz recommendation
        
        Args:
            tenant_id: ID of the tenant
            student_id: ID of the student
            
        Returns:
            DataFrame-compatible list of performance data
        """
        try:
            with self.neo4j_writer.driver.session() as session:
                # Query to get student answers with concept info
                query = """
                MATCH (s:Student {id: $student_id, tenant_id: $tenant_id})
                MATCH (s)-[a:ANSWERED]->(q:Question)
                MATCH (q)-[:BELONGS_TO_CONCEPT]->(c:CourseIdea)
                RETURN q.id as question_id,
                       c.id as concept_id,
                       a.is_correct as is_correct,
                       a.time_taken as time_taken_seconds
                """
                
                result = session.run(
                    query,
                    tenant_id=tenant_id,
                    student_id=student_id
                )
                
                performance_data = []
                for record in result:
                    performance_data.append({
                        'student_id': student_id,
                        'question_id': record['question_id'],
                        'concept_id': record['concept_id'],
                        'is_correct': record['is_correct'] if record['is_correct'] is not None else False,
                        'time_taken_seconds': record['time_taken_seconds'] if record['time_taken_seconds'] is not None else 60
                    })
                
                return performance_data
                
        except Exception as e:
            logger.error(f"Error getting student performance: {str(e)}")
            return []
    
    def get_concept_names(self, tenant_id, concept_ids):
        """
        Get names for specified concept IDs
        
        Args:
            tenant_id: ID of the tenant
            concept_ids: List of concept IDs
            
        Returns:
            Dictionary mapping concept IDs to names
        """
        try:
            with self.neo4j_writer.driver.session() as session:
                # Query to get concept names
                query = """
                MATCH (c:CourseIdea {tenant_id: $tenant_id})
                WHERE c.id IN $concept_ids
                RETURN c.id as id, c.name as name
                """
                
                result = session.run(
                    query,
                    tenant_id=tenant_id,
                    concept_ids=concept_ids
                )
                
                concept_names = {}
                for record in result:
                    concept_names[record['id']] = record['name']
                
                return concept_names
                
        except Exception as e:
            logger.error(f"Error getting concept names: {str(e)}")
            return {}
