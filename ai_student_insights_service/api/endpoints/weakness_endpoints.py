"""
Weakness Pattern Identification Endpoints

API endpoints for identifying and analyzing student weakness patterns.
"""

from fastapi import APIRouter, Request, Depends, HTTPException, Query
from pydantic import BaseModel, Field
from typing import List, Dict, Any, Optional
from loguru import logger
import pandas as pd

from utils.translation import translate_dict
from utils.metrics import track_request_metrics, update_weakness_patterns
from models.weakness_identifier import StudentWeaknessIdentifier
from api.dependencies import get_language


router = APIRouter()


class WeaknessPatternRequest(BaseModel):
    """Request model for weakness pattern identification"""
    tenant_id: str = Field(..., description="Tenant ID")
    course_id: Optional[str] = Field(None, description="Course ID to filter by")
    min_students: Optional[int] = Field(5, description="Minimum students required")
    
    class Config:
        json_schema_extra = {
            "example": {
                "tenant_id": "1",
                "course_id": "algebra101",
                "min_students": 5
            }
        }


class WeaknessPattern(BaseModel):
    """Weakness pattern response model"""
    pattern_id: str
    cluster: int
    student_count: int
    severity: int
    description: str
    weak_course_ideas: List[str]
    recommendations: List[str]
    flagged: bool


class WeaknessPatternResponse(BaseModel):
    """Response model for weakness patterns"""
    status: str
    patterns: List[WeaknessPattern]
    total_students_analyzed: int
    message: Optional[str] = None


@router.post("/identify-patterns", response_model=WeaknessPatternResponse)
@track_request_metrics("POST", "/weakness/identify-patterns")
async def identify_weakness_patterns(
    request: WeaknessPatternRequest,
    req: Request,
    language: str = Depends(get_language)
):
    """
    Identify weakness patterns in student performance
    
    This endpoint analyzes student performance data to identify groups of students
    with similar weakness patterns using unsupervised learning.
    """
    try:
        # Get Neo4j client from request state
        neo4j_client = req.state.neo4j_client
        
        # Get student performance data
        performance_data = neo4j_client.get_all_students_performance(request.tenant_id, request.course_id)
        
        if not performance_data:
            response = translate_dict({
                "status": "$t:general.warning",
                "patterns": [],
                "total_students_analyzed": 0,
                "message": "$t:weakness.no_patterns"
            }, language)
            
            return WeaknessPatternResponse(**response)
        
        # Convert to DataFrame
        df_list = []
        for student_data in performance_data:
            student_id = student_data['student_id']
            for perf in student_data['performance_data']:
                if perf['course_idea_id']:  # Skip entries without course_idea
                    df_list.append({
                        'student_id': student_id,
                        'course_idea_id': perf['course_idea_id'],
                        'course_idea_name': perf['course_idea_name'],
                        'correct_answers': 1 if perf['percentage'] >= 60 else 0,
                        'total_answers': 1,
                        'avg_time_taken': 120  # Mock time for now
                    })
        
        if not df_list:
            response = translate_dict({
                "status": "$t:general.warning",
                "patterns": [],
                "total_students_analyzed": 0,
                "message": "$t:weakness.insufficient_data"
            }, language)
            
            return WeaknessPatternResponse(**response)
        
        performance_df = pd.DataFrame(df_list)
        
        # Aggregate by student and course_idea
        performance_df = performance_df.groupby(['student_id', 'course_idea_id', 'course_idea_name']).agg({
            'correct_answers': 'sum',
            'total_answers': 'sum',
            'avg_time_taken': 'mean'
        }).reset_index()
        
        # Check minimum students
        n_students = performance_df['student_id'].nunique()
        if n_students < request.min_students:
            response = translate_dict({
                "status": "$t:general.warning",
                "patterns": [],
                "total_students_analyzed": n_students,
                "message": "$t:weakness.min_students_required"
            }, language)
            
            response['message'] = response['message'].replace('{count}', str(request.min_students))
            
            return WeaknessPatternResponse(**response)
        
        # Initialize and run weakness identifier
        identifier = StudentWeaknessIdentifier(min_samples=request.min_students)
        patterns = identifier.identify_weaknesses(performance_df)
        
        # Store patterns in Neo4j
        if patterns:
            neo4j_client.store_weakness_patterns(patterns)
            
            # Update metrics
            patterns_by_severity = {}
            for pattern in patterns:
                severity_level = "high" if pattern['severity'] >= 7 else "medium" if pattern['severity'] >= 4 else "low"
                patterns_by_severity[severity_level] = patterns_by_severity.get(severity_level, 0) + 1
            
            update_weakness_patterns(request.tenant_id, patterns_by_severity)
        
        # Prepare response
        response_patterns = [
            WeaknessPattern(**{
                'pattern_id': p['pattern_id'],
                'cluster': p['cluster'],
                'student_count': p['student_count'],
                'severity': p['severity'],
                'description': p['description'],
                'weak_course_ideas': p['weak_course_ideas'],
                'recommendations': p['recommendations'],
                'flagged': p['flagged']
            })
            for p in patterns
        ]
        
        message = translate_dict({
            "message": "$t:weakness.patterns_found"
        }, language)['message'].replace('{count}', str(len(patterns)))
        
        return WeaknessPatternResponse(
            status="success",
            patterns=response_patterns,
            total_students_analyzed=n_students,
            message=message
        )
        
    except Exception as e:
        logger.error(f"Error identifying weakness patterns: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@router.get("/patterns/{tenant_id}", response_model=List[WeaknessPattern])
@track_request_metrics("GET", "/weakness/patterns")
async def get_weakness_patterns(
    tenant_id: str,
    req: Request,
    severity_min: Optional[int] = Query(None, ge=1, le=10),
    limit: Optional[int] = Query(10, ge=1, le=100),
    language: str = Depends(get_language)
):
    """
    Get existing weakness patterns for a tenant
    
    Retrieves previously identified weakness patterns from the database.
    """
    try:
        # Get Neo4j client from request state
        neo4j_client = req.state.neo4j_client
        
        # Check if Neo4j client is available
        if neo4j_client is None:
            logger.error("Neo4j client is not available")
            raise HTTPException(
                status_code=503, 
                detail="Database service is not available. Please check service status."
            )
        
        # Check if the method exists
        if not hasattr(neo4j_client, 'get_weakness_patterns'):
            logger.error(f"Neo4j client does not have 'get_weakness_patterns' method. Available methods: {[method for method in dir(neo4j_client) if not method.startswith('_')]}")
            raise HTTPException(
                status_code=500,
                detail="Database client method not available"
            )
        
        # Get patterns from database
        patterns_data = neo4j_client.get_weakness_patterns(
            tenant_id=tenant_id,
            severity_min=severity_min,
            limit=limit
        )
        
        # Convert to response models
        response_patterns = []
        for pattern_data in patterns_data:
            pattern = WeaknessPattern(
                pattern_id=pattern_data['pattern_id'],
                cluster=pattern_data['cluster'],
                student_count=pattern_data['student_count'],
                severity=pattern_data['severity'],
                description=pattern_data['description'],
                weak_course_ideas=pattern_data['weak_course_ideas'],
                recommendations=pattern_data['recommendations'],
                flagged=pattern_data['flagged']
            )
            response_patterns.append(pattern)
        
        return response_patterns
        
    except HTTPException:
        # Re-raise HTTP exceptions
        raise
    except Exception as e:
        logger.error(f"Error retrieving weakness patterns: {str(e)}")
        logger.error(f"Neo4j client type: {type(req.state.neo4j_client)}")
        logger.error(f"Neo4j client value: {req.state.neo4j_client}")
        raise HTTPException(status_code=500, detail=str(e))


@router.get("/student/{tenant_id}/{student_id}")
@track_request_metrics("GET", "/weakness/student")
async def get_student_weaknesses(
    tenant_id: str,
    student_id: str,
    req: Request,
    language: str = Depends(get_language)
):
    """
    Get weakness analysis for a specific student
    
    Returns the weakness patterns and recommendations for an individual student.
    """
    try:
        # Get Neo4j client
        neo4j_client = req.state.neo4j_client
        
        # Get student performance data
        performance_data = neo4j_client.get_student_performance_data(tenant_id, student_id)
        
        if not performance_data:
            response = translate_dict({
                "status": "$t:general.warning",
                "message": "$t:weakness.no_patterns",
                "student_id": student_id,
                "weaknesses": []
            }, language)
            
            return response
        
        # Analyze weaknesses (simplified version)
        weaknesses = []
        performances = performance_data.get('performances', [])
        
        # Group by course idea and calculate average score
        course_scores = {}
        for perf in performances:
            if 'percentage' in perf:
                course_id = perf.get('course_idea_id', 'unknown')
                if course_id not in course_scores:
                    course_scores[course_id] = []
                course_scores[course_id].append(perf['percentage'])
        
        # Identify weak areas (average score < 60)
        for course_id, scores in course_scores.items():
            avg_score = sum(scores) / len(scores) if scores else 0
            if avg_score < 60:
                weaknesses.append({
                    "course_idea_id": course_id,
                    "average_score": avg_score,
                    "attempts": len(scores),
                    "recommendation": "Focus on additional practice in this area"
                })
        
        response = {
            "status": "success",
            "student_id": student_id,
            "weaknesses": weaknesses,
            "total_weak_areas": len(weaknesses)
        }
        
        return response
        
    except Exception as e:
        logger.error(f"Error getting student weaknesses: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))
