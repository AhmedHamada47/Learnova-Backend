"""
Quiz Recommender Core Module

Main quiz recommendation system that coordinates between different components
to generate personalized quizzes for students.
"""

import numpy as np
import pandas as pd
from typing import Dict, List, Optional, Any
from datetime import datetime
import uuid
from loguru import logger

from services.minio_client import MinioClient
from services.neo4j_client import Neo4jClient
from .quiz_components.student_profiler import StudentProfiler
from .quiz_components.question_selector import QuestionSelector
from .quiz_components.explanation_generator import ExplanationGenerator
from .quiz_components.recommendation_storage import RecommendationStorage


class QuizRecommender:
    """
    Main quiz recommendation system for personalized learning
    """
    
    def __init__(self, num_questions: int = 5, allow_stretch: bool = True, 
                 time_limit_minutes: int = 20):
        """
        Initialize the quiz recommender
        
        Args:
            num_questions: Default number of questions per quiz
            allow_stretch: Whether to include challenging questions
            time_limit_minutes: Time limit for the quiz in minutes
        """
        self.num_questions = num_questions
        self.allow_stretch = allow_stretch
        self.time_limit_minutes = time_limit_minutes
        
        # Initialize components
        self.student_profiler = StudentProfiler()
        self.question_selector = QuestionSelector(
            num_questions=num_questions,
            allow_stretch=allow_stretch
        )
        self.explanation_generator = ExplanationGenerator()
        self.recommendation_storage = RecommendationStorage()
        
        # Service clients
        self.minio_client = MinioClient()
        self.neo4j_client = Neo4jClient()
        
        # Model state
        self.is_fitted = False
        
        logger.info(f"QuizRecommender initialized with {num_questions} questions, "
                   f"stretch={'enabled' if allow_stretch else 'disabled'}")
    
    def fit(self, performance_data: pd.DataFrame, question_data: pd.DataFrame, 
            course_structure_data: pd.DataFrame):
        """
        Train the recommendation model on historical data
        
        Args:
            performance_data: Student performance history
            question_data: Question metadata and difficulty estimates
            course_structure_data: Course structure and concept relationships
        """
        logger.info("Starting model training...")
        
        try:
            # Train student profiler
            self.student_profiler.fit(performance_data)
            
            # Train question selector
            self.question_selector.fit(performance_data, question_data, course_structure_data)
            
            self.is_fitted = True
            logger.info("Model training completed successfully")
            
        except Exception as e:
            logger.error(f"Error during model training: {str(e)}")
            raise
    
    def recommend_quiz(self, student_id: str, course_id: str, tenant_id: str) -> Dict[str, Any]:
        """
        Generate a personalized quiz recommendation
        
        Args:
            student_id: Target student ID
            course_id: Course ID for the quiz
            tenant_id: Tenant ID for multi-tenancy
            
        Returns:
            Dictionary containing quiz recommendation details
        """
        logger.info(f"Generating quiz for student {student_id} in course {course_id}")
        
        try:
            # Get student profile
            student_profile = self.student_profiler.get_profile(student_id, tenant_id)
            
            # Get available questions for the course
            available_questions = self._get_available_questions(course_id, tenant_id)
            
            if not available_questions:
                logger.warning(f"No questions available for course {course_id}")
                return self._generate_empty_quiz(student_id, course_id, tenant_id)
            
            # Determine learning objectives
            learning_objectives = self._determine_learning_objectives(student_profile, course_id)
            
            # Select questions based on objectives
            selected_questions = self.question_selector.select_questions(
                available_questions, student_profile, learning_objectives
            )
            
            # Estimate completion time
            estimated_time = self._estimate_completion_time(selected_questions, student_profile)
            
            # Generate explanation
            explanation = self.explanation_generator.generate_reasoning(
                selected_questions, learning_objectives, student_profile
            )
            
            # Create recommendation ID
            recommendation_id = f"qr-{uuid.uuid4().hex[:12]}"
            
            # Store recommendation for future reference
            recommendation_data = {
                'student_id': student_id,
                'course_id': course_id,
                'tenant_id': tenant_id,
                'questions': selected_questions,
                'objectives': learning_objectives,
                'timestamp': datetime.now().isoformat()
            }
            
            self.recommendation_storage.store_recommendation(recommendation_id, recommendation_data)
            
            return {
                'recommendation_id': recommendation_id,
                'student_id': student_id,
                'course_id': course_id,
                'questions': [
                    {
                        'question_id': q['question_id'],
                        'course_idea_id': q['course_idea_id'],
                        'difficulty': q['estimated_difficulty'],
                        'purpose': q['purpose'],
                        'estimated_time_seconds': q['estimated_time']
                    }
                    for q in selected_questions
                ],
                'estimated_completion_time_minutes': int(estimated_time / 60),
                'focus_areas': learning_objectives['focus_areas'],
                'recommendation_reasoning': explanation,
                'created_at': datetime.now().isoformat()
            }
            
        except Exception as e:
            logger.error(f"Error generating recommendation: {str(e)}")
            # Fall back to default strategy
            return self._generate_default_quiz(student_id, course_id, tenant_id)
    
    def explain_recommendation(self, recommendation_id: str) -> Dict[str, Any]:
        """
        Get detailed explanation for a quiz recommendation
        
        Args:
            recommendation_id: ID of the recommendation to explain
            
        Returns:
            Detailed explanation of the recommendation logic
        """
        try:
            # Retrieve stored recommendation
            recommendation_data = self.recommendation_storage.get_recommendation(recommendation_id)
            
            if not recommendation_data:
                raise ValueError(f"Recommendation {recommendation_id} not found")
            
            # Generate detailed explanation
            explanation_sections = self.explanation_generator.generate_detailed_explanation(
                recommendation_data['questions'],
                recommendation_data['objectives'],
                recommendation_data['student_id']
            )
            
            return {
                'recommendation_id': recommendation_id,
                'explanation_sections': explanation_sections
            }
            
        except Exception as e:
            logger.error(f"Error explaining recommendation: {str(e)}")
            return {
                'recommendation_id': recommendation_id,
                'explanation_sections': {
                    'error': f"Unable to generate explanation: {str(e)}"
                }
            }
    
    def update(self, new_performance_data: pd.DataFrame, new_question_data: pd.DataFrame, 
              new_course_structure: pd.DataFrame):
        """Update model with new data (incremental learning)"""
        logger.info("Updating quiz recommender with new data")
        
        try:
            # Update student profiler
            self.student_profiler.update(new_performance_data)
            
            # Update question selector
            self.question_selector.update(new_performance_data, new_question_data, new_course_structure)
            
            logger.info("Model update completed successfully")
            
        except Exception as e:
            logger.error(f"Error updating model: {str(e)}")
    
    def save_model(self, tenant_id: str, version: str):
        """Save model to MinIO"""
        if not self.is_fitted:
            raise ValueError("Model must be fitted before saving")
        
        model_data = {
            'student_profiler': self.student_profiler.get_state(),
            'question_selector': self.question_selector.get_state(),
            'config': {
                'num_questions': self.num_questions,
                'allow_stretch': self.allow_stretch,
                'time_limit_minutes': self.time_limit_minutes
            },
            'metadata': {
                'version': version,
                'tenant_id': tenant_id,
                'training_timestamp': datetime.now().isoformat()
            }
        }
        
        # Save to MinIO
        path = self.minio_client.save_model(
            model_data,
            model_type='quiz_recommender',
            version=version,
            tenant_id=tenant_id
        )
        
        logger.info(f"Quiz recommender model saved to {path}")
    
    def load_model(self, tenant_id: str, version: Optional[str] = None):
        """Load model from MinIO"""
        # Get latest version if not specified
        if version is None:
            latest = self.minio_client.get_latest_model('quiz_recommender', tenant_id)
            if not latest:
                raise ValueError(f"No quiz recommender models found for tenant {tenant_id}")
            version = latest['version']
        
        # Load model
        model_data = self.minio_client.load_model(
            model_type='quiz_recommender',
            version=version,
            tenant_id=tenant_id
        )
        
        # Restore component states
        self.student_profiler.set_state(model_data['student_profiler'])
        self.question_selector.set_state(model_data['question_selector'])
        
        # Restore configuration
        config = model_data.get('config', {})
        self.num_questions = config.get('num_questions', self.num_questions)
        self.allow_stretch = config.get('allow_stretch', self.allow_stretch)
        self.time_limit_minutes = config.get('time_limit_minutes', self.time_limit_minutes)
        
        self.is_fitted = True
        
        logger.info(f"Quiz recommender model loaded from version {version}")
    
    def _get_available_questions(self, course_id: str, tenant_id: str) -> List[Dict[str, Any]]:
        """Get available questions for a course"""
        try:
            with self.neo4j_client.driver.session() as session:
                query = """
                MATCH (q:Question)-[:BELONGS_TO]->(ci:CourseIdea {course_id: $course_id, tenant_id: $tenant_id})
                RETURN q.question_id as question_id, 
                       ci.course_idea_id as course_idea_id, 
                       ci.name as course_idea_name,
                       q.hardness as difficulty_level, 
                       q.type as question_type,
                       q.name as question_name
                """
                
                result = session.run(query, {
                    'course_id': course_id,
                    'tenant_id': tenant_id
                })
                
                questions = []
                for record in result:
                    # Convert hardness to difficulty level string
                    hardness = record['difficulty_level']
                    try:
                        hardness_int = int(hardness) if hardness is not None else 2
                    except (ValueError, TypeError):
                        hardness_int = 2  # Default to medium if conversion fails
                    
                    if hardness_int <= 1:
                        difficulty = 'easy'
                    elif hardness_int <= 2:
                        difficulty = 'medium'
                    else:
                        difficulty = 'hard'
                    
                    questions.append({
                        'question_id': record['question_id'],
                        'course_idea_id': record['course_idea_id'],
                        'course_idea_name': record['course_idea_name'],
                        'difficulty_level': difficulty,
                        'question_type': record.get('question_type', 'multiple_choice'),
                        'estimated_time': 120,  # Default 2 minutes per question
                        'tags': [record.get('course_idea_name', '')],
                        'question_name': record.get('question_name', f"Question {record['question_id']}")
                    })
                
                logger.info(f"Found {len(questions)} available questions for course {course_id}")
                return questions
                
        except Exception as e:
            logger.error(f"Error getting available questions: {str(e)}")
            return []
    
    def _determine_learning_objectives(self, student_profile: Dict[str, Any], course_id: str) -> Dict[str, Any]:
        """Determine learning objectives based on student profile"""
        objectives = {
            'focus_areas': [],
            'target_difficulty': 'medium',
            'primary_purpose': 'reinforcement',
            'learning_goals': []
        }
        
        accuracy = student_profile['accuracy']
        difficulty_performance = student_profile['difficulty_performance']
        learning_velocity = student_profile['learning_velocity']
        
        # Determine focus areas based on weak performance
        weak_areas = []
        for difficulty, performance in difficulty_performance.items():
            if performance < 0.6:
                weak_areas.append(difficulty)
        
        if weak_areas:
            objectives['focus_areas'] = weak_areas
            objectives['primary_purpose'] = 'remediation'
            objectives['target_difficulty'] = 'easy' if 'easy' in weak_areas else 'medium'
        elif accuracy > 0.8 and learning_velocity > 0.1:
            objectives['primary_purpose'] = 'stretch'
            objectives['target_difficulty'] = 'hard'
            objectives['learning_goals'].append('Challenge with advanced concepts')
        else:
            objectives['primary_purpose'] = 'reinforcement'
            objectives['target_difficulty'] = 'medium'
        
        return objectives
    
    def _estimate_completion_time(self, questions: List[Dict], student_profile: Dict) -> int:
        """Estimate total completion time in seconds"""
        total_time = 0
        
        # Adjust base time by student's average speed
        speed_factor = student_profile['avg_time'] / 120  # 120 is baseline average
        
        for question in questions:
            base_time = question.get('estimated_time', 120)
            adjusted_time = base_time * speed_factor
            total_time += adjusted_time
        
        # Add buffer time (10%)
        total_time *= 1.1
        
        return int(total_time)
    
    def _generate_default_quiz(self, student_id: str, course_id: str, tenant_id: str) -> Dict[str, Any]:
        """Generate a basic quiz when model is not available"""
        logger.info(f"Generating default quiz for student {student_id}")
        
        # Get available questions
        available_questions = self._get_available_questions(course_id, tenant_id)
        
        if not available_questions:
            return self._generate_empty_quiz(student_id, course_id, tenant_id)
        
        # Simple selection: mix of difficulties
        selected_questions = []
        questions_by_difficulty = {
            'easy': [q for q in available_questions if q['difficulty_level'] == 'easy'],
            'medium': [q for q in available_questions if q['difficulty_level'] == 'medium'],
            'hard': [q for q in available_questions if q['difficulty_level'] == 'hard']
        }
        
        # Select 2 easy, 2 medium, 1 hard (if available)
        for difficulty, count in [('easy', 2), ('medium', 2), ('hard', 1)][:self.num_questions]:
            questions_pool = questions_by_difficulty[difficulty]
            if questions_pool:
                selected_count = min(count, len(questions_pool), self.num_questions - len(selected_questions))
                selected = np.random.choice(questions_pool, size=selected_count, replace=False)
                
                for question in selected:
                    selected_questions.append({
                        'question_id': question['question_id'],
                        'course_idea_id': question['course_idea_id'],
                        'difficulty': 0.5,  # Default difficulty
                        'purpose': 'reinforcement',
                        'estimated_time_seconds': 120
                    })
        
        return {
            'recommendation_id': f"default-{uuid.uuid4().hex[:8]}",
            'student_id': student_id,
            'course_id': course_id,
            'questions': selected_questions,
            'estimated_completion_time_minutes': len(selected_questions) * 2,
            'focus_areas': ['general_practice'],
            'recommendation_reasoning': 'Basic quiz with mixed difficulty levels for general practice.',
            'created_at': datetime.now().isoformat()
        }
    
    def _generate_empty_quiz(self, student_id: str, course_id: str, tenant_id: str) -> Dict[str, Any]:
        """Generate empty quiz when no questions are available"""
        return {
            'recommendation_id': f"empty-{uuid.uuid4().hex[:8]}",
            'student_id': student_id,
            'course_id': course_id,
            'questions': [],
            'estimated_completion_time_minutes': 0,
            'focus_areas': [],
            'recommendation_reasoning': 'No questions available for this course.',
            'created_at': datetime.now().isoformat()
        }


# Export the model
__all__ = ["QuizRecommender"]
