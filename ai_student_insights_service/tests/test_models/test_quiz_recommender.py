"""
Tests for Quiz Recommender Model

Unit tests for the quiz recommendation system and its components.
"""

import pytest
import pandas as pd
import numpy as np
from unittest.mock import Mock, patch, MagicMock
from datetime import datetime

from models.quiz_recommender import QuizRecommender
from models.quiz_components.student_profiler import StudentProfiler
from models.quiz_components.question_selector import QuestionSelector
from models.quiz_components.explanation_generator import ExplanationGenerator
from models.quiz_components.recommendation_storage import RecommendationStorage


class TestQuizRecommender:
    """Test the main QuizRecommender class"""
    
    def test_init(self):
        """Test QuizRecommender initialization"""
        recommender = QuizRecommender(num_questions=5, allow_stretch=True, time_limit_minutes=20)
        
        assert recommender.num_questions == 5
        assert recommender.allow_stretch == True
        assert recommender.time_limit_minutes == 20
        assert recommender.is_fitted == False
        assert isinstance(recommender.student_profiler, StudentProfiler)
        assert isinstance(recommender.question_selector, QuestionSelector)
        assert isinstance(recommender.explanation_generator, ExplanationGenerator)
        assert isinstance(recommender.recommendation_storage, RecommendationStorage)
    
    @patch('models.quiz_recommender.MinioClient')
    @patch('models.quiz_recommender.Neo4jClient')
    def test_fit_success(self, mock_neo4j, mock_minio, sample_student_data, 
                        sample_question_data, sample_course_structure):
        """Test successful model fitting"""
        recommender = QuizRecommender()
        
        # Mock the component fit methods
        recommender.student_profiler.fit = Mock()
        recommender.question_selector.fit = Mock()
        
        # Test fitting
        recommender.fit(sample_student_data, sample_question_data, sample_course_structure)
        
        # Verify components were called
        recommender.student_profiler.fit.assert_called_once_with(sample_student_data)
        recommender.question_selector.fit.assert_called_once_with(
            sample_student_data, sample_question_data, sample_course_structure
        )
        assert recommender.is_fitted == True
    
    @patch('models.quiz_recommender.MinioClient')
    @patch('models.quiz_recommender.Neo4jClient')
    def test_recommend_quiz_not_fitted(self, mock_neo4j, mock_minio):
        """Test quiz recommendation when model is not fitted"""
        recommender = QuizRecommender()
        recommender._get_available_questions = Mock(return_value=[
            {
                'question_id': 'q_1',
                'course_idea_id': 'concept_1',
                'difficulty_level': 'medium',
                'question_type': 'multiple_choice',
                'estimated_time': 120,
                'tags': []
            }
        ])
        
        result = recommender.recommend_quiz("student_1", "course_1", "tenant_1")
        
        assert 'recommendation_id' in result
        assert result['student_id'] == "student_1"
        assert result['course_id'] == "course_1"
        assert 'default' in result['recommendation_id']  # Uses default strategy


# Integration test
@pytest.mark.integration
@patch('models.quiz_recommender.MinioClient')
@patch('models.quiz_recommender.Neo4jClient')
def test_end_to_end_recommendation(mock_neo4j, mock_minio, sample_student_data,
                                  sample_question_data, sample_course_structure):
    """Test end-to-end recommendation process"""
    # Mock external dependencies
    mock_neo4j_instance = mock_neo4j.return_value
    mock_neo4j_instance.execute_query = Mock(return_value=[])
    
    # Create and train recommender
    recommender = QuizRecommender(num_questions=3, allow_stretch=True)
    recommender.fit(sample_student_data, sample_question_data, sample_course_structure)
    
    # Mock available questions
    recommender._get_available_questions = Mock(return_value=[
        {
            'question_id': 'q_1',
            'course_idea_id': 'concept_1',
            'course_idea_name': 'Linear Equations',
            'difficulty_level': 'medium',
            'question_type': 'multiple_choice',
            'estimated_time': 120,
            'tags': ['algebra']
        },
        {
            'question_id': 'q_2',
            'course_idea_id': 'concept_1',
            'course_idea_name': 'Linear Equations',
            'difficulty_level': 'easy',
            'question_type': 'true_false',
            'estimated_time': 60,
            'tags': ['basics']
        },
        {
            'question_id': 'q_3',
            'course_idea_id': 'concept_2',
            'course_idea_name': 'Quadratic Equations',
            'difficulty_level': 'hard',
            'question_type': 'short_answer',
            'estimated_time': 180,
            'tags': ['advanced']
        }
    ])
    
    # Generate recommendation
    result = recommender.recommend_quiz('student_1', 'algebra101', 'tenant_1')
    
    # Verify result structure
    assert 'recommendation_id' in result
    assert result['student_id'] == 'student_1'
    assert result['course_id'] == 'algebra101'
    assert 'questions' in result
    assert len(result['questions']) <= 3
    assert 'estimated_completion_time_minutes' in result
    assert 'focus_areas' in result
    assert 'recommendation_reasoning' in result
    assert 'created_at' in result
    
    # Verify each question has required fields
    for question in result['questions']:
        assert 'question_id' in question
        assert 'course_idea_id' in question
        assert 'difficulty' in question
        assert 'purpose' in question
        assert 'estimated_time_seconds' in question
    
    print(f"\n✅ End-to-end test passed!")
    print(f"Generated recommendation for {len(result['questions'])} questions")
    print(f"Estimated time: {result['estimated_completion_time_minutes']} minutes")
    print(f"Focus areas: {result['focus_areas']}")
