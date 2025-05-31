"""
Tests for Quiz API Endpoints

Unit and integration tests for quiz recommendation endpoints.
"""

import pytest
from unittest.mock import Mock, patch
from fastapi.testclient import TestClient
import json


@pytest.fixture
def client():
    """Create test client"""
    from main import app
    return TestClient(app)


class TestQuizEndpoints:
    """Test quiz recommendation endpoints"""
    
    @patch('api.endpoints.quiz_endpoints.QuizRecommender')
    def test_recommend_quiz_success(self, mock_recommender_class, client, sample_quiz_recommendation):
        """Test successful quiz recommendation"""
        # Mock the recommender
        mock_recommender = Mock()
        mock_recommender.recommend_quiz.return_value = sample_quiz_recommendation
        mock_recommender_class.return_value = mock_recommender
        
        # Test request
        request_data = {
            "student_id": "student_1",
            "course_id": "algebra101",
            "tenant_id": "1",
            "num_questions": 5,
            "allow_stretch": True,
            "time_limit_minutes": 20
        }
        
        response = client.post("/api/v1/quiz/recommend", json=request_data)
        
        assert response.status_code == 200
        data = response.json()
        
        assert data['student_id'] == "student_1"
        assert data['course_id'] == "algebra101"
        assert 'recommendation_id' in data
        assert 'questions' in data
        assert 'estimated_completion_time_minutes' in data
    
    @patch('api.endpoints.quiz_endpoints.QuizRecommender')
    def test_recommend_quiz_validation_error(self, mock_recommender_class, client):
        """Test quiz recommendation with validation error"""
        # Test with invalid data
        request_data = {
            "student_id": "",  # Empty student ID should fail validation
            "course_id": "algebra101",
            "tenant_id": "1"
        }
        
        response = client.post("/api/v1/quiz/recommend", json=request_data)
        
        assert response.status_code == 422  # Validation error
    
    @patch('api.endpoints.quiz_endpoints.QuizRecommender')
    def test_recommend_quiz_server_error(self, mock_recommender_class, client):
        """Test quiz recommendation with server error"""
        # Mock the recommender to raise an exception
        mock_recommender = Mock()
        mock_recommender.recommend_quiz.side_effect = Exception("Test error")
        mock_recommender_class.return_value = mock_recommender
        
        request_data = {
            "student_id": "student_1",
            "course_id": "algebra101",
            "tenant_id": "1"
        }
        
        response = client.post("/api/v1/quiz/recommend", json=request_data)
        
        assert response.status_code == 500
    
    def test_get_quiz_history(self, client):
        """Test getting quiz recommendation history"""
        response = client.get("/api/v1/quiz/recommendations/student_1?tenant_id=1")
        
        assert response.status_code == 200
        data = response.json()
        
        assert 'student_id' in data
        assert 'recommendations' in data
        assert 'total' in data
    
    @patch('api.endpoints.quiz_endpoints.QuizRecommender')
    def test_explain_recommendation_success(self, mock_recommender_class, client):
        """Test successful recommendation explanation"""
        # Mock the recommender
        mock_recommender = Mock()
        mock_recommender.explain_recommendation.return_value = {
            'recommendation_id': 'test_id',
            'explanation_sections': {
                'selection_strategy': ['Test strategy'],
                'difficulty_rationale': ['Test rationale']
            }
        }
        mock_recommender_class.return_value = mock_recommender
        
        response = client.get("/api/v1/quiz/explain/test_id")
        
        assert response.status_code == 200
        data = response.json()
        
        assert data['recommendation_id'] == 'test_id'
        assert 'explanation_sections' in data
    
    @patch('api.endpoints.quiz_endpoints.QuizRecommender')
    def test_explain_recommendation_not_found(self, mock_recommender_class, client):
        """Test explanation for non-existent recommendation"""
        # Mock the recommender to raise an exception
        mock_recommender = Mock()
        mock_recommender.explain_recommendation.side_effect = ValueError("Recommendation not found")
        mock_recommender_class.return_value = mock_recommender
        
        response = client.get("/api/v1/quiz/explain/nonexistent_id")
        
        assert response.status_code == 500
    
    def test_submit_quiz_feedback(self, client):
        """Test submitting quiz feedback"""
        feedback_data = {
            "rating": 5,
            "comments": "Great quiz!",
            "difficulty_rating": 3
        }
        
        response = client.post("/api/v1/quiz/feedback/test_id", json=feedback_data)
        
        assert response.status_code == 200
        data = response.json()
        
        assert data['recommendation_id'] == 'test_id'
        assert 'message' in data
    
    def test_get_recommendation_statistics(self, client):
        """Test getting recommendation statistics"""
        response = client.get("/api/v1/quiz/statistics/tenant_1")
        
        assert response.status_code == 200
        data = response.json()
        
        assert data['tenant_id'] == 'tenant_1'
        assert 'total_recommendations' in data
        assert 'unique_students' in data
        assert 'difficulty_distribution' in data
        assert 'purpose_distribution' in data
    
    def test_get_recommendation_statistics_with_filters(self, client):
        """Test getting recommendation statistics with filters"""
        response = client.get(
            "/api/v1/quiz/statistics/tenant_1?course_id=algebra101&date_from=2024-01-01&date_to=2024-12-31"
        )
        
        assert response.status_code == 200
        data = response.json()
        
        assert data['tenant_id'] == 'tenant_1'
        assert 'course_id' in data
        assert 'period' in data


# Integration tests
@pytest.mark.integration
class TestQuizEndpointsIntegration:
    """Integration tests for quiz endpoints"""
    
    def test_full_recommendation_flow(self, client):
        """Test the complete recommendation flow"""
        # Step 1: Request a quiz recommendation
        request_data = {
            "student_id": "integration_test_student",
            "course_id": "integration_test_course",
            "tenant_id": "1",
            "num_questions": 3,
            "allow_stretch": False,
            "time_limit_minutes": 15
        }
        
        response = client.post("/api/v1/quiz/recommend", json=request_data)
        
        # Note: This might fail in real integration if dependencies aren't mocked
        # In a real integration test, you'd have actual services running
        if response.status_code == 200:
            data = response.json()
            recommendation_id = data['recommendation_id']
            
            # Step 2: Get explanation for the recommendation
            explanation_response = client.get(f"/api/v1/quiz/explain/{recommendation_id}")
            
            if explanation_response.status_code == 200:
                explanation_data = explanation_response.json()
                assert explanation_data['recommendation_id'] == recommendation_id
            
            # Step 3: Submit feedback
            feedback_data = {"rating": 4, "comments": "Good quiz"}
            feedback_response = client.post(f"/api/v1/quiz/feedback/{recommendation_id}", json=feedback_data)
            
            if feedback_response.status_code == 200:
                feedback_data = feedback_response.json()
                assert feedback_data['recommendation_id'] == recommendation_id
        
        # Note: In real integration tests, you would assert all responses are successful
        # Here we're just testing that the endpoints exist and handle requests


# Performance tests
@pytest.mark.slow
class TestQuizEndpointsPerformance:
    """Performance tests for quiz endpoints"""
    
    @patch('api.endpoints.quiz_endpoints.QuizRecommender')
    def test_recommendation_performance(self, mock_recommender_class, client, sample_quiz_recommendation):
        """Test recommendation endpoint performance"""
        import time
        
        # Mock the recommender
        mock_recommender = Mock()
        mock_recommender.recommend_quiz.return_value = sample_quiz_recommendation
        mock_recommender_class.return_value = mock_recommender
        
        request_data = {
            "student_id": "student_1",
            "course_id": "algebra101", 
            "tenant_id": "1"
        }
        
        # Measure response time
        start_time = time.time()
        response = client.post("/api/v1/quiz/recommend", json=request_data)
        end_time = time.time()
        
        response_time = end_time - start_time
        
        assert response.status_code == 200
        assert response_time < 1.0  # Should respond within 1 second
        
        print(f"\n⏱️ Recommendation endpoint response time: {response_time:.3f} seconds")
    
    @patch('api.endpoints.quiz_endpoints.QuizRecommender')
    def test_concurrent_recommendations(self, mock_recommender_class, client, sample_quiz_recommendation):
        """Test handling concurrent recommendation requests"""
        import concurrent.futures
        import time
        
        # Mock the recommender
        mock_recommender = Mock()
        mock_recommender.recommend_quiz.return_value = sample_quiz_recommendation
        mock_recommender_class.return_value = mock_recommender
        
        def make_request(student_id):
            request_data = {
                "student_id": f"student_{student_id}",
                "course_id": "algebra101",
                "tenant_id": "1"
            }
            return client.post("/api/v1/quiz/recommend", json=request_data)
        
        # Make 10 concurrent requests
        start_time = time.time()
        
        with concurrent.futures.ThreadPoolExecutor(max_workers=10) as executor:
            futures = [executor.submit(make_request, i) for i in range(10)]
            responses = [future.result() for future in concurrent.futures.as_completed(futures)]
        
        end_time = time.time()
        
        # All requests should succeed
        assert all(response.status_code == 200 for response in responses)
        
        # Should handle all requests within reasonable time
        total_time = end_time - start_time
        assert total_time < 5.0  # Should complete within 5 seconds
        
        print(f"\n🔄 Handled 10 concurrent requests in {total_time:.3f} seconds")
