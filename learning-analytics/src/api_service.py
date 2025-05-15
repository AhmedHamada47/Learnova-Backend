from fastapi import FastAPI, HTTPException, Query, Depends
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field
from typing import List, Dict, Any, Optional
import uvicorn
import joblib
import logging
import os
import sys
import config
from loguru import logger

# Configure logger
logging.basicConfig(level=logging.INFO)
logger.add("api_service.log", rotation="100 MB", level="DEBUG")

# Initialize FastAPI app
app = FastAPI(
    title="Student Weakness Identifier API",
    description="API for identifying student weaknesses based on performance data",
    version="1.0.0"
)

# Add CORS middleware
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # In production, specify allowed origins
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Initialize MinIO client safely
minio_client = None
try:
    from minio_client import MinioClient
    minio_client = MinioClient()
    logger.info("MinIO client initialized for API service")
except Exception as e:
    logger.warning(f"Failed to initialize MinIO client: {str(e)}")
    logger.info("API service will run with limited functionality (no model storage/retrieval)")

# Initialize Neo4j writer
neo4j_writer = None
try:
    from neo4j_writer import Neo4jWriter
    neo4j_writer = Neo4jWriter()
    logger.info("Neo4j writer initialized for API service")
except Exception as e:
    logger.error(f"Failed to initialize Neo4j writer: {str(e)}")
    logger.error("API service will have limited functionality (no graph storage)")

# Import model
try:
    from models.weakness_identifier import StudentWeaknessIdentifier
    logger.info("StudentWeaknessIdentifier model imported successfully")
except Exception as e:
    logger.error(f"Failed to import StudentWeaknessIdentifier: {str(e)}")
    logger.error("API service will have limited functionality (no weakness identification)")

# Import other required modules
try:
    import pandas as pd
    import time
    import uuid
    logger.info("All required modules imported successfully")
except Exception as e:
    logger.error(f"Failed to import required modules: {str(e)}")
    sys.exit(1)  # This is critical - exit if we can't import pandas

# Define data models
class StudentAnswer(BaseModel):
    student_id: str
    question_id: str
    is_correct: bool
    time_taken_to_answer: Optional[int] = None
    online_passed_exam_id: Optional[str] = None
    student_awarded_mark: Optional[float] = None
    max_question_mark: Optional[float] = None

class CourseIdea(BaseModel):
    id: str
    name: str
    course_id: Optional[str] = None
    
class Question(BaseModel):
    id: str
    course_idea_id: str
    name: Optional[str] = None
    text: Optional[str] = None
    hardness: Optional[str] = None
    type: Optional[str] = None

class PerformanceData(BaseModel):
    student_id: str
    course_idea_id: str
    course_idea_name: str
    correct_answers: int
    total_answers: int
    avg_time_taken: Optional[float] = None

class WeaknessPattern(BaseModel):
    pattern_id: str
    cluster: int
    student_ids: List[str]
    student_count: int
    weak_course_ideas: List[str]
    weak_features: List[Dict[str, Any]]
    severity: int
    description: str
    recommendations: List[str]

class ProcessDataRequest(BaseModel):
    tenant_id: str
    student_answers: Optional[List[StudentAnswer]] = None
    questions: Optional[List[Question]] = None
    course_ideas: Optional[List[CourseIdea]] = None

class IdentifyWeaknessRequest(BaseModel):
    tenant_id: str
    performance_data: List[PerformanceData]

# Dependency to get model for tenant
async def get_model(tenant_id: str):
    """Get the latest model for a tenant, or a new model if none found or MinIO is unavailable"""
    # If we don't have MinIO, return a new model
    if not minio_client:
        logger.info(f"MinIO client not available, creating new model for tenant {tenant_id}")
        return StudentWeaknessIdentifier()
    
    try:
        # Try to get the latest model for this tenant
        latest_model_key = minio_client.get_latest_model(
            config.MINIO_MODEL_BUCKET, 
            f"models/{tenant_id}/"
        )
        
        if latest_model_key:
            try:
                # Load model from MinIO
                model_data = minio_client.load_model(
                    config.MINIO_MODEL_BUCKET,
                    latest_model_key
                )
                
                # Return the scaler and clustering model
                if isinstance(model_data, dict) and 'scaler' in model_data and 'clustering' in model_data:
                    # Recreate the model with the fitted components
                    model = StudentWeaknessIdentifier()
                    model.scaler = model_data['scaler']
                    model.clustering = model_data['clustering']
                    logger.info(f"Loaded model from MinIO for tenant {tenant_id}: {latest_model_key}")
                    return model
            except Exception as e:
                logger.error(f"Error loading model data for tenant {tenant_id}: {str(e)}")
    except Exception as e:
        logger.error(f"Error looking up model for tenant {tenant_id}: {str(e)}")
    
    # If no model found or error, return a new model
    logger.info(f"Creating new model for tenant {tenant_id}")
    return StudentWeaknessIdentifier()

@app.get("/")
async def root():
    """Root endpoint"""
    return {"message": "Student Weakness Identifier API running"}

@app.get("/health")
async def health_check():
    """Health check endpoint"""
    return {
        "status": "healthy",
        "minio_available": minio_client is not None,
        "neo4j_available": neo4j_writer is not None,
        "timestamp": time.time()
    }

@app.post("/api/process-data")
async def process_data(request: ProcessDataRequest):
    """Process student data and save it to Neo4j"""
    if not neo4j_writer:
        raise HTTPException(status_code=503, detail="Neo4j service unavailable")
    
    try:
        tenant_id = request.tenant_id
        processed_count = 0
        errors_count = 0
        
        # Process course ideas
        if request.course_ideas:
            for course_idea in request.course_ideas:
                try:
                    properties = course_idea.dict(exclude={'id'})
                    neo4j_writer.upsert_course_idea(tenant_id, course_idea.id, properties)
                    processed_count += 1
                except Exception as e:
                    logger.error(f"Error processing course idea {course_idea.id}: {str(e)}")
                    errors_count += 1
        
        # Process questions
        if request.questions:
            for question in request.questions:
                try:
                    properties = question.dict(exclude={'id', 'course_idea_id'})
                    neo4j_writer.upsert_question(tenant_id, question.id, question.course_idea_id, properties)
                    processed_count += 1
                except Exception as e:
                    logger.error(f"Error processing question {question.id}: {str(e)}")
                    errors_count += 1
        
        # Process student answers
        if request.student_answers:
            for answer in request.student_answers:
                try:
                    # Make sure student exists
                    neo4j_writer.upsert_student(tenant_id, answer.student_id)
                    
                    # Record the answer
                    properties = answer.dict(exclude={'student_id', 'question_id', 'is_correct', 'time_taken_to_answer'})
                    neo4j_writer.record_student_answer(
                        tenant_id, 
                        answer.student_id, 
                        answer.question_id,
                        answer.is_correct,
                        answer.time_taken_to_answer,
                        properties
                    )
                    processed_count += 1
                except Exception as e:
                    logger.error(f"Error processing student answer: {str(e)}")
                    errors_count += 1
        
        return {
            "status": "success",
            "tenant_id": tenant_id,
            "processed_count": processed_count,
            "errors_count": errors_count,
            "message": f"Successfully processed {processed_count} items with {errors_count} errors"
        }
        
    except Exception as e:
        logger.error(f"Error processing data: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))

@app.post("/api/identify-weaknesses")
async def identify_weaknesses(
    request: IdentifyWeaknessRequest,
    model: StudentWeaknessIdentifier = Depends(get_model)
):
    """Identify weakness patterns in student performance data"""
    try:
        # Convert data to DataFrame
        df = pd.DataFrame([item.dict() for item in request.performance_data])
        
        # Fit model if needed
        if not hasattr(model, 'clustering') or model.clustering is None:
            model.fit(df)
        
        # Identify weaknesses
        patterns = model.identify_weaknesses(df)
        
        # Store patterns in Neo4j if available
        if neo4j_writer:
            saved_patterns = 0
            for pattern in patterns:
                try:
                    neo4j_writer.record_weakness_pattern(
                        pattern_id=pattern['pattern_id'],
                        tenant_id=request.tenant_id,
                        course_idea_ids=pattern['weak_course_ideas'],
                        student_ids=pattern['student_ids'],
                        severity=pattern['severity'],
                        description=pattern['description'],
                        recommendations=pattern['recommendations']
                    )
                    saved_patterns += 1
                except Exception as e:
                    logger.error(f"Error storing pattern in Neo4j: {str(e)}")
            
            logger.info(f"Saved {saved_patterns} patterns to Neo4j")
        
        # Store model in MinIO if available
        if minio_client:
            try:
                model_data = {
                    'scaler': model.scaler,
                    'clustering': model.clustering
                }
                model_key = f"models/{request.tenant_id}/weakness_model_{int(time.time())}.joblib"
                minio_client.save_model(model_data, config.MINIO_MODEL_BUCKET, model_key)
                logger.info(f"Saved model to MinIO: {model_key}")
            except Exception as e:
                logger.warning(f"Error saving model to MinIO (non-critical): {str(e)}")
        
        return {
            "status": "success",
            "tenant_id": request.tenant_id,
            "pattern_count": len(patterns),
            "patterns": patterns
        }
        
    except Exception as e:
        logger.error(f"Error identifying weaknesses: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))

@app.get("/api/weakness-patterns/{tenant_id}")
async def get_weakness_patterns(tenant_id: str, limit: int = 10):
    """Get weakness patterns for a tenant from Neo4j"""
    if not neo4j_writer:
        raise HTTPException(status_code=503, detail="Neo4j service unavailable")
    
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
            LIMIT $limit
            """
            
            result = session.run(query, tenant_id=tenant_id, limit=limit)
            
            patterns = []
            for record in result:
                # Convert neo4j data to Python types
                pattern = {
                    "pattern_id": record["pattern_id"],
                    "severity": record["severity"],
                    "description": record["description"],
                    "recommendations": record["recommendations"],
                    "created_at": record["created_at"],
                    "student_ids": record["student_ids"],
                    "student_count": len(record["student_ids"]),
                    "course_idea_ids": record["course_idea_ids"]
                }
                patterns.append(pattern)
            
            return {
                "status": "success",
                "tenant_id": tenant_id,
                "patterns": patterns
            }
            
    except Exception as e:
        logger.error(f"Error getting weakness patterns: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))

def start():
    """Start the API server"""
    # Use direct call to uvicorn.run instead of importing the app
    # This approach won't attempt to register signal handlers
    uvicorn.run(
        app,
        host=config.FASTAPI_HOST,
        port=config.FASTAPI_PORT,
        reload=config.FASTAPI_DEBUG
    )

if __name__ == "__main__":
    start()
