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
        # In production, this would query Neo4j for stored recommendations
        # For now, return a mock response
        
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
        # In production, this would aggregate data from Neo4j
        # For now, return mock statistics
        
        stats = {
            "tenant_id": tenant_id,
            "period": {
                "from": date_from or "2024-01-01",
                "to": date_to or datetime.now().strftime("%Y-%m-%d")
            },
            "total_recommendations": 0,
            "unique_students": 0,
            "average_questions_per_quiz": 5,
            "difficulty_distribution": {
                "easy": 30,
                "medium": 50,
                "hard": 20
            },
            "purpose_distribution": {
                "remediation": 35,
                "reinforcement": 40,
                "stretch": 15,
                "exploration": 10
            },
            "average_completion_time_minutes": 18,
            "student_satisfaction_score": 4.2
        }
        
        if course_id:
            stats["course_id"] = course_id
        
        return stats
        
    except Exception as e:
        logger.error(f"Error getting recommendation statistics: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))
