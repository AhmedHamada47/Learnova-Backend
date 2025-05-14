import pandas as pd
from typing import List, Dict, Any, Optional
from loguru import logger
import uuid
from datetime import datetime

from .model_training import StudentModelTrainer
from .question_selection import QuestionSelector
from .recommendation_builder import RecommendationBuilder
from .results_processor import ResultsProcessor

class QuizRecommender:
    """
    Quiz recommender using association rules and classification to generate
    personalized quizzes based on identified student weaknesses.
    """
    
    def __init__(self):
        """Initialize the quiz recommender"""
        self.model_trainer = StudentModelTrainer()
        self.question_selector = QuestionSelector()
        self.recommendation_builder = RecommendationBuilder()
        self.results_processor = ResultsProcessor()
    
    def fit(self, performance_data: pd.DataFrame, questions_data: pd.DataFrame):
        """
        Fit the model to student performance and questions data
        
        Args:
            performance_data: DataFrame with student performance data
            questions_data: DataFrame with question data
        """
        logger.info(f"Fitting quiz recommender with {len(performance_data)} performance records")
        
        try:
            # Train all model components
            self.model_trainer.fit(performance_data, questions_data)
            
            # Share trained components with other modules
            self.question_selector.set_model_components(
                self.model_trainer.association_rules,
                self.model_trainer.concept_difficulties,
                self.model_trainer.scaler,
                self.model_trainer.classifier
            )
            
            logger.info("Quiz recommender fitted successfully")
            
        except Exception as e:
            logger.error(f"Error fitting quiz recommender: {str(e)}")
    
    def recommend_quiz(self, 
                      student_id: str, 
                      tenant_id: str,
                      weakness_patterns: List[Dict[str, Any]],
                      available_questions: pd.DataFrame,
                      student_performance: pd.DataFrame,
                      params: Dict[str, Any] = None) -> Dict[str, Any]:
        """
        Generate personalized quiz recommendations
        
        Args:
            student_id: ID of the student
            tenant_id: ID of the tenant
            weakness_patterns: List of weakness patterns from the weakness identifier
            available_questions: DataFrame of available questions
            student_performance: DataFrame of the student's past performance
            params: Additional parameters (question_count, target_duration, etc.)
            
        Returns:
            Quiz recommendation object
        """
        # Set default parameters
        if params is None:
            params = {}
            
        question_count = params.get('question_count', 6)
        target_duration_minutes = params.get('target_duration_minutes', 25)
        include_stretch = params.get('include_stretch_questions', True)
        
        # Find the student's most relevant weakness pattern
        relevant_pattern = self._find_most_relevant_pattern(student_id, weakness_patterns)
        
        if relevant_pattern is None:
            logger.warning(f"No relevant weakness pattern found for student {student_id}")
            return self.recommendation_builder.create_generic_recommendation(
                student_id, 
                tenant_id, 
                available_questions, 
                self.question_selector,
                question_count, 
                target_duration_minutes
            )
        
        # Get weak concepts from the pattern
        weak_concepts = relevant_pattern.get('weak_course_ideas', [])
        
        if not weak_concepts:
            logger.warning(f"No weak concepts found in pattern for student {student_id}")
            return self.recommendation_builder.create_generic_recommendation(
                student_id, 
                tenant_id, 
                available_questions,
                self.question_selector,
                question_count, 
                target_duration_minutes
            )
        
        # Get related concepts from association rules
        related_concepts = self.question_selector.get_related_concepts(weak_concepts)
        
        # Select questions
        selected_questions = self.question_selector.select_questions(
            student_id,
            tenant_id,
            weak_concepts,
            related_concepts,
            available_questions,
            student_performance,
            question_count,
            include_stretch
        )
        
        # Create the recommendation object
        return self.recommendation_builder.create_recommendation(
            student_id,
            tenant_id,
            selected_questions,
            weak_concepts,
            related_concepts,
            relevant_pattern,
            target_duration_minutes
        )
    
    def _find_most_relevant_pattern(self, student_id: str, 
                                    weakness_patterns: List[Dict[str, Any]]) -> Optional[Dict[str, Any]]:
        """
        Find the most relevant weakness pattern for a student
        
        Args:
            student_id: ID of the student
            weakness_patterns: List of weakness patterns
            
        Returns:
            Most relevant pattern or None if not found
        """
        # First look for patterns where this student is directly included
        for pattern in weakness_patterns:
            if student_id in pattern.get('student_ids', []):
                return pattern
                
        # If not found, return the most severe pattern (assuming it's most important)
        if weakness_patterns:
            return sorted(weakness_patterns, key=lambda p: p.get('severity', 0), reverse=True)[0]
            
        return None
    
    def process_quiz_results(self, 
                            quiz_id: str,
                            student_id: str,
                            tenant_id: str,
                            question_results: List[Dict[str, Any]]) -> Dict[str, Any]:
        """
        Process quiz results and generate follow-up recommendations
        
        Args:
            quiz_id: ID of the quiz
            student_id: ID of the student
            tenant_id: ID of the tenant
            question_results: List of question results
            
        Returns:
            Follow-up recommendation object
        """
        return self.results_processor.process_results(
            quiz_id,
            student_id,
            tenant_id,
            question_results
        )
