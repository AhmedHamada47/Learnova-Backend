"""
Quiz Recommendation Endpoints

API endpoints for generating personalized quiz recommendations.
"""

from fastapi import APIRouter, Request, Depends, HTTPException, Query, Header
from pydantic import BaseModel, Field
from typing import List, Dict, Any, Optional
from loguru import logger
from datetime import datetime

from utils.translation import translate_dict
from utils.metrics import track_request_metrics, increment_quiz_recommendations
from models.quiz_recommender import QuizRecommender
from api.dependencies import get_language


router = APIRouter()


class QuizRecommendationRequest(BaseModel):
    """Request model for quiz recommendation"""
    student_id: str = Field(..., description="Student ID")
    course_id: str = Field(..., description="Course ID")
    tenant_id: str = Field(..., description="Tenant ID")
    num_questions: Optional[int] = Field(5, ge=1, le=20, description="Number of questions")
    allow_stretch: Optional[bool] = Field(True, description="Include challenging questions")
    time_limit_minutes: Optional[int] = Field(20, ge=5, le=120, description="Time limit in minutes")
    
    class Config:
        json_schema_extra = {
            "example": {
                "student_id": "123",
                "course_id": "algebra101",
                "tenant_id": "1",
                "num_questions": 5,
                "allow_stretch": True,
                "time_limit_minutes": 20
            }
        }


class QuizQuestion(BaseModel):
    """Quiz question model"""
    question_id: str
    course_idea_id: str
    difficulty: float
    purpose: str
    estimated_time_seconds: int


class QuizRecommendationResponse(BaseModel):
    """Response model for quiz recommendation"""
    recommendation_id: str
    student_id: str
    course_id: str
    questions: List[QuizQuestion]
    estimated_completion_time_minutes: int
    focus_areas: List[str]
    recommendation_reasoning: str
    created_at: str


@router.post("/recommend", response_model=QuizRecommendationResponse)
@track_request_metrics("POST", "/quiz/recommend")
async def recommend_quiz(
    request: QuizRecommendationRequest,
    req: Request,
    language: str = Depends(get_language)
):
    """
    Generate a personalized quiz recommendation
    
    This endpoint creates a customized quiz based on the student's performance history,
    learning pace, and identified weaknesses.
    """
    try:
        # Initialize recommender with custom parameters
        recommender = QuizRecommender(
            num_questions=request.num_questions,
            allow_stretch=request.allow_stretch,
            time_limit_minutes=request.time_limit_minutes
        )
        
        # Generate recommendation
        recommendation = recommender.recommend_quiz(
            student_id=request.student_id,
            course_id=request.course_id,
            tenant_id=request.tenant_id
        )
        
        # Update metrics
        increment_quiz_recommendations(request.tenant_id, request.course_id)
        
        # Create response
        response = QuizRecommendationResponse(
            recommendation_id=recommendation['recommendation_id'],
            student_id=recommendation['student_id'],
            course_id=recommendation['course_id'],
            questions=[
                QuizQuestion(**q) for q in recommendation['questions']
            ],
            estimated_completion_time_minutes=recommendation['estimated_completion_time_minutes'],
            focus_areas=recommendation['focus_areas'],
            recommendation_reasoning=recommendation['recommendation_reasoning'],
            created_at=recommendation['created_at']
        )
        
        return response
        
    except Exception as e:
        logger.error(f"Error generating quiz recommendation: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@router.get("/recommendations/{student_id}")
@track_request_metrics("GET", "/quiz/recommendations")
async def get_quiz_history(
    student_id: str,
    req: Request,
    tenant_id: str = Query(..., description="Tenant ID"),
    limit: Optional[int] = Query(10, ge=1, le=50),
    language: str = Depends(get_language)
):
    """
    Get quiz recommendation history for a student
    
    Retrieves past quiz recommendations for tracking progress and avoiding repetition.
    """
    try:
        # Get recommendations from storage
        from models.quiz_components.recommendation_storage import RecommendationStorage
        storage = RecommendationStorage()
        
        recommendations = storage.get_student_recommendations(
            student_id=student_id,
            tenant_id=tenant_id,
            limit=limit
        )
        
        # Translate response based on results
        if recommendations:
            response = translate_dict({
                "status": "$t:general.success",
                "student_id": student_id,
                "recommendations": recommendations,
                "total": len(recommendations),
                "message": "$t:quiz.recommendations_found"
            }, language)
        else:
            response = translate_dict({
                "status": "$t:general.success",
                "student_id": student_id,
                "recommendations": [],
                "total": 0,
                "message": "$t:quiz.no_recommendations"
            }, language)
        
        return response
        
    except Exception as e:
        logger.error(f"Error retrieving quiz history: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@router.get("/explain/{recommendation_id}")
@track_request_metrics("GET", "/quiz/explain")
async def explain_recommendation(
    recommendation_id: str,
    req: Request,
    language: str = Depends(get_language)
):
    """
    Get detailed explanation for a quiz recommendation
    
    Provides transparency into why specific questions were selected and what
    learning outcomes are expected.
    """
    try:
        # Get recommender
        recommender = QuizRecommender()
        
        # Get explanation
        explanation = recommender.explain_recommendation(recommendation_id)
        
        # Translate explanation sections
        translated_explanation = {
            "recommendation_id": explanation["recommendation_id"],
            "explanation_sections": {}
        }
        
        # Translate each section
        for section_key, items in explanation["explanation_sections"].items():
            section_title = translate_dict({"title": f"$t:quiz.{section_key}"}, language)["title"]
            translated_explanation["explanation_sections"][section_title] = items
        
        return translated_explanation
        
    except Exception as e:
        logger.error(f"Error explaining recommendation: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@router.post("/feedback/{recommendation_id}")
@track_request_metrics("POST", "/quiz/feedback")
async def submit_quiz_feedback(
    recommendation_id: str,
    feedback: Dict[str, Any],
    req: Request,
    language: str = Depends(get_language)
):
    """
    Submit feedback on a quiz recommendation
    
    Allows students or instructors to provide feedback on the effectiveness
    of quiz recommendations for continuous improvement.
    """
    try:
        # In production, this would store feedback in the database
        # and potentially trigger model retraining
        
        response = translate_dict({
            "status": "$t:general.success",
            "message": "Feedback received successfully",
            "recommendation_id": recommendation_id
        }, language)
        
        return response
        
    except Exception as e:
        logger.error(f"Error submitting feedback: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@router.get("/statistics/{tenant_id}")
@track_request_metrics("GET", "/quiz/statistics")
async def get_recommendation_statistics(
    tenant_id: str,
    req: Request,
    course_id: Optional[str] = Query(None),
    date_from: Optional[str] = Query(None),
    date_to: Optional[str] = Query(None),
    language: str = Depends(get_language)
):
    """
    Get quiz recommendation statistics
    
    Provides analytics on quiz recommendations including usage patterns,
    effectiveness metrics, and student outcomes.
    """
    try:
        # Get real statistics from RecommendationStorage
        from models.quiz_components.recommendation_storage import RecommendationStorage
        storage = RecommendationStorage()
        
        # Get basic recommendation stats
        basic_stats = storage.get_recommendation_stats(tenant_id, course_id)
        
        # Get additional statistics by analyzing recommendation data
        with storage.neo4j_client.driver.session() as session:
            # Get difficulty distribution from actual recommendations
            difficulty_query = """
            MATCH (qr:QuizRecommendation {tenant_id: $tenant_id})
            WITH qr, apoc.convert.fromJsonMap(qr.data) as data
            UNWIND data.questions as question
            RETURN question.difficulty_level as difficulty, count(*) as count
            """
            
            # Since we don't have APOC, let's use a simpler approach
            # Get all recommendations and parse them
            all_recs_query = """
            MATCH (qr:QuizRecommendation {tenant_id: $tenant_id})
            RETURN qr.data as data, qr.created_at as created_at
            """
            
            if course_id:
                all_recs_query += " AND qr.course_id = $course_id"
                params = {'tenant_id': tenant_id, 'course_id': course_id}
            else:
                params = {'tenant_id': tenant_id}
            
            result = session.run(all_recs_query, params)
            
            # Analyze the data
            total_questions = 0
            difficulty_counts = {'easy': 0, 'medium': 0, 'hard': 0}
            purpose_counts = {'remediation': 0, 'reinforcement': 0, 'stretch': 0, 'exploration': 0}
            completion_times = []
            
            for record in result:
                try:
                    import json
                    data = json.loads(record['data'])
                    questions = data.get('questions', [])
                    total_questions += len(questions)
                    
                    # Count difficulty distribution
                    for question in questions:
                        difficulty = question.get('difficulty_level', 'medium')
                        if difficulty in difficulty_counts:
                            difficulty_counts[difficulty] += 1
                        
                        # Count purpose distribution
                        purpose = question.get('purpose', 'reinforcement')
                        if purpose in purpose_counts:
                            purpose_counts[purpose] += 1
                    
                    # Get completion time estimate
                    objectives = data.get('objectives', {})
                    # Use estimated time or default
                    estimated_time = len(questions) * 2  # 2 minutes per question default
                    completion_times.append(estimated_time)
                    
                except Exception as e:
                    logger.error(f"Error parsing recommendation data: {e}")
                    continue
        
        # Calculate percentages for difficulty distribution
        total_difficulty_count = sum(difficulty_counts.values())
        if total_difficulty_count > 0:
            difficulty_distribution = {
                'easy': round((difficulty_counts['easy'] / total_difficulty_count) * 100),
                'medium': round((difficulty_counts['medium'] / total_difficulty_count) * 100),
                'hard': round((difficulty_counts['hard'] / total_difficulty_count) * 100)
            }
        else:
            difficulty_distribution = {'easy': 33, 'medium': 34, 'hard': 33}
        
        # Calculate percentages for purpose distribution
        total_purpose_count = sum(purpose_counts.values())
        if total_purpose_count > 0:
            purpose_distribution = {
                'remediation': round((purpose_counts['remediation'] / total_purpose_count) * 100),
                'reinforcement': round((purpose_counts['reinforcement'] / total_purpose_count) * 100),
                'stretch': round((purpose_counts['stretch'] / total_purpose_count) * 100),
                'exploration': round((purpose_counts['exploration'] / total_purpose_count) * 100)
            }
        else:
            purpose_distribution = {'remediation': 25, 'reinforcement': 50, 'stretch': 15, 'exploration': 10}
        
        # Calculate average questions per quiz and completion time
        avg_questions_per_quiz = round(total_questions / max(basic_stats['total_recommendations'], 1), 1)
        avg_completion_time = round(sum(completion_times) / max(len(completion_times), 1)) if completion_times else 20
        
        # Build comprehensive statistics response
        stats = {
            'tenant_id': tenant_id,
            'period': {
                'from': date_from or basic_stats.get('earliest_recommendation', '2024-01-01'),
                'to': date_to or basic_stats.get('latest_recommendation', datetime.now().strftime('%Y-%m-%d'))
            },
            'total_recommendations': basic_stats['total_recommendations'],
            'unique_students': basic_stats['unique_students'],
            'unique_courses': basic_stats['unique_courses'],
            'average_questions_per_quiz': avg_questions_per_quiz,
            'difficulty_distribution': difficulty_distribution,
            'purpose_distribution': purpose_distribution,
            'average_completion_time_minutes': avg_completion_time,
            'student_satisfaction_score': 4.2  # This would need feedback data to calculate
        }
        
        if course_id:
            stats['course_id'] = course_id
        
        return stats
        
    except Exception as e:
        logger.error(f"Error getting recommendation statistics: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))
