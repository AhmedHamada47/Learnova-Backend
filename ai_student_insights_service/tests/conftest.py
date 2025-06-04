"""
Test Configuration and Fixtures

Global pytest configuration and shared fixtures for the test suite.
"""

import pytest
import pandas as pd
import numpy as np
from datetime import datetime, timedelta
from unittest.mock import Mock, AsyncMock, MagicMock
import asyncio
from typing import Dict, List, Any
import uuid

# Set random seed for reproducible tests
np.random.seed(42)


@pytest.fixture(scope="session")
def event_loop():
    """Create an instance of the default event loop for the test session."""
    loop = asyncio.get_event_loop_policy().new_event_loop()
    yield loop
    loop.close()


@pytest.fixture
def sample_student_data():
    """Generate sample student performance data for testing"""
    return pd.DataFrame([
        {
            'student_id': 'student_1',
            'question_id': 'q_1',
            'correct': 1,
            'time_taken': 120,
            'difficulty_level': 'medium',
            'course_idea_id': 'concept_1',
            'timestamp': datetime.now() - timedelta(days=1)
        },
        {
            'student_id': 'student_1',
            'question_id': 'q_2',
            'correct': 0,
            'time_taken': 180,
            'difficulty_level': 'hard',
            'course_idea_id': 'concept_2',
            'timestamp': datetime.now() - timedelta(days=1)
        },
        {
            'student_id': 'student_2',
            'question_id': 'q_1',
            'correct': 1,
            'time_taken': 90,
            'difficulty_level': 'medium',
            'course_idea_id': 'concept_1',
            'timestamp': datetime.now() - timedelta(days=2)
        }
    ])


@pytest.fixture
def sample_question_data():
    """Generate sample question metadata for testing"""
    return pd.DataFrame([
        {
            'question_id': 'q_1',
            'course_idea_id': 'concept_1',
            'difficulty_level': 'medium',
            'question_type': 'multiple_choice',
            'tags': ['algebra', 'equations']
        },
        {
            'question_id': 'q_2',
            'course_idea_id': 'concept_2',
            'difficulty_level': 'hard',
            'question_type': 'short_answer',
            'tags': ['calculus', 'derivatives']
        },
        {
            'question_id': 'q_3',
            'course_idea_id': 'concept_1',
            'difficulty_level': 'easy',
            'question_type': 'true_false',
            'tags': ['algebra', 'basics']
        }
    ])


@pytest.fixture
def sample_course_structure():
    """Generate sample course structure data for testing"""
    return pd.DataFrame([
        {
            'course_idea_id': 'concept_1',
            'course_id': 'algebra101',
            'name': 'Linear Equations',
            'prerequisite_ids': [],
            'difficulty_order': 1
        },
        {
            'course_idea_id': 'concept_2',
            'course_id': 'algebra101',
            'name': 'Quadratic Equations',
            'prerequisite_ids': ['concept_1'],
            'difficulty_order': 2
        }
    ])


@pytest.fixture
def mock_neo4j_client():
    """Mock Neo4j client for testing"""
    mock_client = Mock()
    mock_client.execute_query = Mock(return_value=[])
    mock_client.store_raw_event = Mock(return_value=True)
    mock_client.store_student_features = Mock(return_value=True)
    mock_client.store_weakness_patterns = Mock(return_value=True)
    mock_client.store_quiz_recommendation = Mock(return_value=True)
    mock_client.get_student_performance_data = Mock(return_value=None)
    mock_client.get_all_students_performance = Mock(return_value=[])
    mock_client.close = Mock()
    return mock_client


@pytest.fixture
def mock_minio_client():
    """Mock MinIO client for testing"""
    mock_client = Mock()
    mock_client.save_model = Mock(return_value="ml-data/models/test/v1.0/model.pkl")
    mock_client.load_model = Mock(return_value={'test': 'data'})
    mock_client.get_latest_model = Mock(return_value={'version': 'v1.0'})
    mock_client.list_model_versions = Mock(return_value=['v1.0', 'v0.9'])
    return mock_client


@pytest.fixture
def mock_kafka_consumer():
    """Mock Kafka consumer for testing"""
    mock_consumer = Mock()
    mock_consumer.initialize_consumer = Mock()
    mock_consumer.register_callback = Mock()
    mock_consumer.start_async = Mock()
    mock_consumer.stop = Mock()
    mock_consumer.consume_messages = Mock()
    mock_consumer.get_consumer_lag = Mock(return_value={})
    return mock_consumer


@pytest.fixture
def mock_spark_processor():
    """Mock Spark processor for testing"""
    mock_processor = Mock()
    mock_processor.process_streaming_data = Mock()
    mock_processor.calculate_features = Mock(return_value={})
    mock_processor.stop = Mock()
    return mock_processor


@pytest.fixture
def sample_cdc_event():
    """Generate sample CDC event data"""
    return {
        'payload': {
            'op': 'c',  # Create operation
            'after': {
                'id': 123,
                'user_id': 456,
                'question_id': 789,
                'is_correct': True,
                'time_taken_to_answer': 120,
                'online_passed_exam_id': 101,
                'created_at': '2024-01-01T10:00:00Z'
            },
            'source': {
                'table': 'online_exam_student_answers'
            },
            'ts_ms': 1704110400000
        },
        '_tenant_id': '1',
        '_table': 'online_exam_student_answers',
        '_op': 'c'
    }


@pytest.fixture
def sample_quiz_recommendation():
    """Generate sample quiz recommendation"""
    return {
        'recommendation_id': f'qr-{uuid.uuid4().hex[:12]}',
        'student_id': 'student_1',
        'course_id': 'algebra101',
        'questions': [
            {
                'question_id': 'q_1',
                'course_idea_id': 'concept_1',
                'difficulty': 0.6,
                'purpose': 'reinforcement',
                'estimated_time_seconds': 120
            },
            {
                'question_id': 'q_2',
                'course_idea_id': 'concept_2',
                'difficulty': 0.8,
                'purpose': 'stretch',
                'estimated_time_seconds': 180
            }
        ],
        'estimated_completion_time_minutes': 5,
        'focus_areas': ['concept_1'],
        'recommendation_reasoning': 'Test recommendation',
        'created_at': datetime.now().isoformat()
    }


@pytest.fixture
def sample_weakness_patterns():
    """Generate sample weakness patterns"""
    return [
        {
            'pattern_id': f'wp-{uuid.uuid4().hex[:8]}',
            'cluster': 0,
            'student_ids': ['student_1', 'student_2'],
            'student_count': 2,
            'weak_course_ideas': ['concept_1'],
            'severity': 7,
            'description': 'Students struggling with linear equations',
            'recommendations': ['Additional practice exercises', 'Review prerequisite concepts'],
            'flagged': True
        }
    ]


@pytest.fixture
def mock_translation_service():
    """Mock translation service for testing"""
    mock_service = Mock()
    mock_service.translate_dict = Mock(side_effect=lambda d, lang: d)  # Return input unchanged
    mock_service.parse_accept_language = Mock(return_value='en')
    return mock_service


@pytest.fixture
def fastapi_test_client():
    """Create FastAPI test client"""
    from fastapi.testclient import TestClient
    from main import app
    return TestClient(app)


# Test data generators
def generate_performance_data(num_students: int = 10, num_questions: int = 20) -> pd.DataFrame:
    """Generate realistic performance data for testing"""
    data = []
    
    for student_id in range(1, num_students + 1):
        student_ability = np.random.uniform(0.3, 0.9)  # Student ability level
        
        for question_id in range(1, num_questions + 1):
            question_difficulty = np.random.uniform(0.2, 0.8)
            
            # Probability of correct answer
            prob_correct = max(0.1, min(0.9, student_ability - question_difficulty + 0.5))
            correct = np.random.random() < prob_correct
            
            # Time taken (influenced by difficulty and correctness)
            base_time = 60 + question_difficulty * 120
            if correct:
                time_taken = base_time * np.random.uniform(0.8, 1.2)
            else:
                time_taken = base_time * np.random.uniform(1.2, 2.0)
            
            data.append({
                'student_id': f'student_{student_id}',
                'question_id': f'q_{question_id}',
                'correct': 1 if correct else 0,
                'time_taken': int(time_taken),
                'difficulty_level': 'easy' if question_difficulty < 0.4 else 'medium' if question_difficulty < 0.7 else 'hard',
                'course_idea_id': f'concept_{(question_id - 1) % 5 + 1}',  # 5 concepts
                'timestamp': datetime.now() - timedelta(days=np.random.randint(0, 30))
            })
    
    return pd.DataFrame(data)


def generate_question_metadata(num_questions: int = 20) -> pd.DataFrame:
    """Generate question metadata for testing"""
    question_types = ['multiple_choice', 'true_false', 'short_answer', 'essay']
    difficulty_levels = ['easy', 'medium', 'hard']
    
    data = []
    for question_id in range(1, num_questions + 1):
        data.append({
            'question_id': f'q_{question_id}',
            'course_idea_id': f'concept_{(question_id - 1) % 5 + 1}',
            'difficulty_level': np.random.choice(difficulty_levels),
            'question_type': np.random.choice(question_types),
            'tags': [f'tag_{np.random.randint(1, 6)}' for _ in range(np.random.randint(1, 4))],
            'estimated_time': np.random.randint(60, 300)
        })
    
    return pd.DataFrame(data)


def generate_course_structure(num_concepts: int = 5) -> pd.DataFrame:
    """Generate course structure for testing"""
    data = []
    
    for concept_id in range(1, num_concepts + 1):
        prerequisites = []
        if concept_id > 1 and np.random.random() < 0.3:  # 30% chance of prerequisites
            num_prereqs = np.random.randint(1, min(3, concept_id))
            prerequisites = [f'concept_{i}' for i in np.random.choice(concept_id - 1, num_prereqs, replace=False) + 1]
        
        data.append({
            'course_idea_id': f'concept_{concept_id}',
            'course_id': 'test_course',
            'name': f'Test Concept {concept_id}',
            'prerequisite_ids': prerequisites,
            'difficulty_order': concept_id,
            'learning_objectives': [f'Understand concept {concept_id}', f'Apply concept {concept_id}'],
            'estimated_duration_minutes': np.random.randint(20, 60)
        })
    
    return pd.DataFrame(data)


# Custom pytest markers
pytestmark = pytest.mark.asyncio
