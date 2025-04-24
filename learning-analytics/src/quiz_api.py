from fastapi import APIRouter, HTTPException, Depends, Query
from pydantic import BaseModel, Field
from typing import List, Dict, Any, Optional
import pandas as pd
import time
from loguru import logger
from neo4j_writer import Neo4jWriter
from neo4j_quiz_methods import QuizMethods
from models.quiz_recommender import QuizRecommender
from models.weakness_identifier import StudentWeaknessIdentifier
from minio_client import MinioClient
from translation_service import translation_service
import config
import json

# Define data models
class QuizParameters(BaseModel):
    target_duration_minutes: Optional[int] = 25
    question_count: Optional[int] = 6
    focus_areas: Optional[List[str]] = None
    include_stretch_questions: Optional[bool] = True

class QuizRecommendationRequest(BaseModel):
    student_id: str
    tenant_id: str
    quiz_type: str = "practice"
    parameters: Optional[QuizParameters] = None

class QuestionResult(BaseModel):
    question_id: str
    student_answer: Any
    is_correct: bool
    time_taken_seconds: int
    hints_used: Optional[int] = 0

class QuizResultsRequest(BaseModel):
    quiz_id: str
    student_id: str
    tenant_id: str
    completed_at: str
    duration_seconds: int
    question_results: List[QuestionResult]

# Create router
quiz_router = APIRouter(prefix="/api/quiz", tags=["quiz"])

# Dependency to get Quiz Recommender model
async def get_quiz_recommender(tenant_id: str):
    """Get quiz recommender for a tenant"""
    # For now, we just return a new instance
    # In the future, this could load a trained model from storage
    return QuizRecommender()

# Dependency to get Quiz Methods
async def get_quiz_methods():
    """Get quiz methods helper with Neo4j writer"""
    if not hasattr(get_quiz_methods, "instance"):
        writer = Neo4jWriter()
        get_quiz_methods.instance = QuizMethods(writer)
    return get_quiz_methods.instance

# Dependency to get weakness patterns
async def get_weakness_patterns(tenant_id: str, neo4j_writer: Neo4jWriter):
    """Get weakness patterns for a tenant"""
    try:
        with neo4j_writer.driver.session() as session:
            query = """
            MATCH (w:WeaknessPattern {tenant_id: $tenant_id})
            OPTIONAL MATCH (s:Student)-[:HAS_WEAKNESS]->(w)
            WITH w, collect(DISTINCT s.id) as student_ids
            OPTIONAL MATCH (w)-[:INVOLVES_CONCEPT]->(c:CourseIdea)
            WITH w, student_ids, collect(DISTINCT c.id) as course_idea_ids
            RETURN w.id AS pattern_id, 
                   w.severity AS severity, 
                   w.description AS description,
                   w.recommendations AS recommendations,
                   w.created_at AS created_at,
                   student_ids,
                   course_idea_ids
            ORDER BY w.created_at DESC
            """
            
            result = session.run(query, tenant_id=tenant_id)
            
            patterns = []
            for record in result:
                pattern = {
                    "pattern_id": record["pattern_id"],
                    "severity": record["severity"],
                    "description": record["description"],
                    "recommendations": record["recommendations"],
                    "created_at": record["created_at"],
                    "student_ids": record["student_ids"],
                    "student_count": len(record["student_ids"]),
                    "weak_course_ideas": record["course_idea_ids"]
                }
                patterns.append(pattern)
            
            return patterns
            
    except Exception as e:
        logger.error(f"Error getting weakness patterns: {str(e)}")
        return []

@quiz_router.post("/recommendations")
async def generate_quiz_recommendation(
    request: QuizRecommendationRequest,
    recommender: QuizRecommender = Depends(get_quiz_recommender),
    quiz_methods: QuizMethods = Depends(get_quiz_methods),
    neo4j_writer: Neo4jWriter = Depends(lambda: Neo4jWriter())
):
    """
    Generate a personalized quiz recommendation for a student
    """
    try:
        # Set default parameters if not provided
        if request.parameters is None:
            request.parameters = QuizParameters()
            
        parameters = {
            "target_duration_minutes": request.parameters.target_duration_minutes,
            "question_count": request.parameters.question_count,
            "include_stretch_questions": request.parameters.include_stretch_questions
        }
        
        # Get weakness patterns
        weakness_patterns = await get_weakness_patterns(request.tenant_id, neo4j_writer)
        
        if not weakness_patterns:
            logger.warning(f"No weakness patterns found for tenant {request.tenant_id}")
            
        # Get available questions for recommendation
        available_questions = quiz_methods.get_questions_for_recommendation(
            tenant_id=request.tenant_id,
            student_id=request.student_id
        )
        
        if not available_questions:
            raise HTTPException(
                status_code=404, 
                detail=translation_service.translate("messages.no_questions_available", "en")
            )
            
        # Get student performance data
        student_performance = quiz_methods.get_student_performance(
            tenant_id=request.tenant_id,
            student_id=request.student_id
        )
        
        # Convert to pandas DataFrames
        questions_df = pd.DataFrame(available_questions)
        performance_df = pd.DataFrame(student_performance) if student_performance else pd.DataFrame()
        
        # Generate quiz recommendation
        recommendation = recommender.recommend_quiz(
            student_id=request.student_id,
            tenant_id=request.tenant_id,
            weakness_patterns=weakness_patterns,
            available_questions=questions_df,
            student_performance=performance_df,
            params=parameters
        )
        
        # Record the recommendation in Neo4j
        quiz_id = quiz_methods.record_quiz_recommendation(recommendation)
        
        # Return the recommendation
        return recommendation
        
    except Exception as e:
        logger.error(f"Error generating quiz recommendation: {str(e)}")
        raise HTTPException(
            status_code=500, 
            detail=translation_service.translate("messages.processing_error", "en")
        )

@quiz_router.post("/results")
async def submit_quiz_results(
    request: QuizResultsRequest,
    recommender: QuizRecommender = Depends(get_quiz_recommender),
    quiz_methods: QuizMethods = Depends(get_quiz_methods)
):
    """
    Submit quiz results and get follow-up recommendations
    """
    try:
        # Record the quiz results in Neo4j
        quiz_methods.record_quiz_results(
            quiz_id=request.quiz_id,
            tenant_id=request.tenant_id,
            student_id=request.student_id,
            question_results=request.question_results
        )
        
        # Process results to generate follow-up recommendations
        follow_up = recommender.process_quiz_results(
            quiz_id=request.quiz_id,
            student_id=request.student_id,
            tenant_id=request.tenant_id,
            question_results=[result.dict() for result in request.question_results]
        )
        
        # Return the follow-up recommendations
        return follow_up
        
    except Exception as e:
        logger.error(f"Error processing quiz results: {str(e)}")
        raise HTTPException(
            status_code=500, 
            detail=translation_service.translate("messages.processing_error", "en")
        )

@quiz_router.get("/{quiz_id}")
async def get_quiz(
    quiz_id: str,
    tenant_id: str,
    quiz_methods: QuizMethods = Depends(get_quiz_methods)
):
    """
    Get a quiz by ID
    """
    try:
        # Get the quiz from Neo4j
        with quiz_methods.neo4j_writer.driver.session() as session:
            query = """
            MATCH (q:Quiz {id: $quiz_id, tenant_id: $tenant_id})
            OPTIONAL MATCH (q)-[i:INCLUDES]->(qu:Question)
            WITH q, qu, i
            ORDER BY i.order
            RETURN q.id as id,
                   q.title as title,
                   q.description as description,
                   q.estimated_duration as estimated_duration,
                   q.difficulty_level as difficulty_level,
                   q.status as status,
                   q.created_at as created_at,
                   collect({
                       question_id: qu.id,
                       order: i.order,
                       difficulty: i.difficulty,
                       selection_reason: i.selection_reason,
                       time_estimate: i.time_estimate
                   }) as questions
            """
            
            result = session.run(
                query,
                quiz_id=quiz_id,
                tenant_id=tenant_id
            )
            
            record = result.single()
            
            if not record:
                raise HTTPException(
                    status_code=404, 
                    detail=translation_service.translate("messages.quiz_not_found", "en")
                )
                
            # Parse the question data
            questions = []
            for q in record["questions"]:
                if q["question_id"] is None:
                    continue
                    
                # Parse the selection reason if it's stored as a JSON string
                selection_reason = q["selection_reason"]
                if isinstance(selection_reason, str):
                    try:
                        selection_reason = json.loads(selection_reason)
                    except:
                        selection_reason = {}
                        
                questions.append({
                    "question_id": q["question_id"],
                    "order": q["order"],
                    "difficulty_for_student": q["difficulty"],
                    "selection_reason": selection_reason,
                    "time_estimate_seconds": q["time_estimate"]
                })
                
            # Sort questions by order
            questions = sorted(questions, key=lambda q: q["order"])
                
            # Construct the quiz object
            quiz = {
                "id": record["id"],
                "title": record["title"],
                "description": record["description"],
                "estimated_duration_minutes": record["estimated_duration"],
                "difficulty_level": record["difficulty_level"],
                "status": record["status"],
                "created_at": record["created_at"],
                "questions": questions
            }
            
            return quiz
            
    except HTTPException:
        raise
    except Exception as e:
        logger.error(f"Error getting quiz: {str(e)}")
        raise HTTPException(
            status_code=500, 
            detail=translation_service.translate("messages.processing_error", "en")
        )

@quiz_router.get("/student/{student_id}")
async def get_student_quizzes(
    student_id: str,
    tenant_id: str,
    status: Optional[str] = None,
    limit: int = 10,
    quiz_methods: QuizMethods = Depends(get_quiz_methods)
):
    """
    Get quizzes for a student
    """
    try:
        # Get the quizzes from Neo4j
        with quiz_methods.neo4j_writer.driver.session() as session:
            # Build the query based on whether status is provided
            query_parts = [
                "MATCH (q:Quiz {tenant_id: $tenant_id})",
                "MATCH (q)-[:RECOMMENDED_FOR]->(s:Student {id: $student_id})"
            ]
            
            # Add status filter if provided
            if status:
                query_parts.append("WHERE q.status = $status")
                
            # Complete the query
            query_parts.extend([
                "RETURN q.id as id,",
                "       q.title as title,",
                "       q.description as description,",
                "       q.estimated_duration as estimated_duration,",
                "       q.difficulty_level as difficulty_level,",
                "       q.status as status,",
                "       q.created_at as created_at",
                "ORDER BY q.created_at DESC",
                "LIMIT $limit"
            ])
            
            query = "\n".join(query_parts)
            
            # Prepare parameters
            params = {
                "tenant_id": tenant_id,
                "student_id": student_id,
                "limit": limit
            }
            
            if status:
                params["status"] = status
                
            # Run the query
            result = session.run(query, **params)
            
            quizzes = []
            for record in result:
                quizzes.append({
                    "id": record["id"],
                    "title": record["title"],
                    "description": record["description"],
                    "estimated_duration_minutes": record["estimated_duration"],
                    "difficulty_level": record["difficulty_level"],
                    "status": record["status"],
                    "created_at": record["created_at"]
                })
                
            return quizzes
            
    except Exception as e:
        logger.error(f"Error getting student quizzes: {str(e)}")
        raise HTTPException(
            status_code=500, 
            detail=translation_service.translate("messages.processing_error", "en")
        )
