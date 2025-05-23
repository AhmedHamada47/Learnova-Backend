from fastapi import FastAPI, HTTPException, Query, Depends, BackgroundTasks
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field
from typing import List, Dict, Any, Optional
import uvicorn
import joblib
import logging
import os
import config
from loguru import logger
from minio_client import MinioClient
from neo4j_writer import Neo4jWriter
from models.weakness_identifier import StudentWeaknessIdentifier
import pandas as pd
import time
import uuid
import asyncio
from datetime import datetime

# Set up logging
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

# Initialize MinIO client
minio_client = None
try:
    minio_client = MinioClient()
    logger.info("MinIO client initialized")
except Exception as e:
    logger.error(f"Failed to initialize MinIO client: {str(e)}")

# Initialize Neo4j writer
neo4j_writer = None
try:
    neo4j_writer = Neo4jWriter()
    logger.info("Neo4j writer initialized")
except Exception as e:
    logger.error(f"Failed to initialize Neo4j writer: {str(e)}")

# Global variable to track processing status
processing_status = {
    "is_processing": False,
    "last_run": None,
    "status": "idle",
    "message": "",
    "processed_records": 0,
    "errors": 0
}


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


class StartProcessingRequest(BaseModel):
    tenant_id: Optional[str] = None
    force_reprocess: bool = False
    max_records: Optional[int] = None


# Background task functions
async def process_unprocessed_data(tenant_id: Optional[str] = None, max_records: Optional[int] = None):
    """Background task to process unprocessed data"""
    global processing_status

    if not neo4j_writer:
        processing_status.update({
            "status": "error",
            "message": "Neo4j service unavailable",
            "is_processing": False
        })
        return

    processing_status.update({
        "is_processing": True,
        "status": "running",
        "message": "Processing unprocessed data...",
        "processed_records": 0,
        "errors": 0,
        "last_run": datetime.now().isoformat()
    })

    try:
        # Get unprocessed data
        limit = max_records or config.BATCH_PROCESSING_MAX_RECORDS
        unprocessed = neo4j_writer.get_unprocessed_raw_data(
            tenant_id=tenant_id,
            limit=limit
        )

        logger.info(f"Found {len(unprocessed)} unprocessed records")

        if not unprocessed:
            processing_status.update({
                "status": "completed",
                "message": "No unprocessed records found",
                "is_processing": False
            })
            return

        processed_count = 0
        error_count = 0

        # Process each record
        for record in unprocessed:
            try:
                record_id = record["id"]
                tenant_id_from_record = record["tenant_id"]
                data_type = record["data_type"]
                data = record["data"]

                # Add table and tenant_id for processing
                data["_table"] = data_type
                if "tenant_id" not in data:
                    data["tenant_id"] = tenant_id_from_record

                # Process the record based on type
                await process_record_by_type(tenant_id_from_record, data_type, data)

                # Mark as processed
                neo4j_writer.mark_raw_data_processed(record_id)
                processed_count += 1

                # Update status periodically
                if processed_count % 10 == 0:
                    processing_status["processed_records"] = processed_count
                    processing_status["errors"] = error_count
                    processing_status["message"] = f"Processed {processed_count}/{len(unprocessed)} records"

            except Exception as e:
                error_count += 1
                logger.error(f"Error processing record {record['id']}: {str(e)}")
                neo4j_writer.flag_raw_data(record["id"], True, reason=str(e))

        # Update final status
        processing_status.update({
            "status": "completed",
            "message": f"Processing completed. {processed_count} records processed, {error_count} errors",
            "processed_records": processed_count,
            "errors": error_count,
            "is_processing": False
        })

        logger.info(f"Batch processing completed: {processed_count} processed, {error_count} errors")

    except Exception as e:
        logger.error(f"Error during batch processing: {str(e)}")
        processing_status.update({
            "status": "error",
            "message": f"Processing failed: {str(e)}",
            "is_processing": False
        })


async def process_record_by_type(tenant_id: str, data_type: str, data: dict):
    """Process a single record based on its type"""
    try:
        if data_type == 'questions':
            await process_question_record(tenant_id, data)
        elif data_type == 'online_exam_student_answers':
            await process_student_answer_record(tenant_id, data)
        elif data_type == 'course_ideas':
            await process_course_idea_record(tenant_id, data)
        else:
            logger.debug(f"Skipping unhandled data type: {data_type}")
    except Exception as e:
        logger.error(f"Error processing {data_type} record: {str(e)}")
        raise


async def process_question_record(tenant_id: str, data: dict):
    """Process a question record"""
    question_id = data.get('id')
    course_idea_id = data.get('course_idea_id')

    if not question_id or not course_idea_id:
        return

    properties = {
        'name': data.get('name', ''),
        'text': data.get('text', ''),
        'hardness': data.get('hardness', '1'),
        'type': data.get('type', ''),
    }

    neo4j_writer.upsert_question(tenant_id, question_id, course_idea_id, properties)


async def process_course_idea_record(tenant_id: str, data: dict):
    """Process a course idea record"""
    course_idea_id = data.get('id')

    if not course_idea_id:
        return

    properties = {
        'name': data.get('name', ''),
        'course_id': data.get('course_id', ''),
        'order': data.get('order', 0),
    }

    neo4j_writer.upsert_course_idea(tenant_id, course_idea_id, properties)


async def process_student_answer_record(tenant_id: str, data: dict):
    """Process a student answer record"""
    student_id = data.get('user_id')
    question_id = data.get('question_id')
    is_correct = data.get('is_correct', False)
    time_taken = data.get('time_taken_to_answer')

    if not student_id or not question_id:
        return

    # Create student if not exists
    neo4j_writer.upsert_student(tenant_id, student_id)

    # Record the answer
    properties = {
        'online_passed_exam_id': data.get('online_passed_exam_id'),
        'student_awarded_mark': data.get('student_awarded_mark'),
        'max_question_mark': data.get('max_question_mark'),
    }

    neo4j_writer.record_student_answer(
        tenant_id, student_id, question_id, is_correct, time_taken, properties
    )


# Dependency to get model for tenant
async def get_model(tenant_id: str):
    """Get the latest model for a tenant"""
    if not minio_client:
        # If MinIO is not available, create a new model
        return StudentWeaknessIdentifier()

    try:
        # Try to get the latest model for this tenant
        latest_model_key = minio_client.get_latest_model(
            config.MINIO_MODEL_BUCKET,
            f"models/{tenant_id}/"
        )

        if latest_model_key:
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
                return model
    except Exception as e:
        logger.error(f"Error loading model for tenant {tenant_id}: {str(e)}")

    # If no model found or error, return a new model
    return StudentWeaknessIdentifier()


# API Endpoints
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


@app.post("/api/start-processing")
async def start_processing(
    request: StartProcessingRequest,
    background_tasks: BackgroundTasks
):
    """Start processing unprocessed data in the background"""
    global processing_status

    if processing_status["is_processing"]:
        return {
            "status": "already_running",
            "message": "Processing is already in progress",
            "current_status": processing_status
        }

    # Add background task
    background_tasks.add_task(
        process_unprocessed_data,
        tenant_id=request.tenant_id,
        max_records=request.max_records
    )

    return {
        "status": "started",
        "message": "Processing started in background",
        "tenant_id": request.tenant_id,
        "max_records": request.max_records or config.BATCH_PROCESSING_MAX_RECORDS
    }


@app.get("/api/processing-status")
async def get_processing_status():
    """Get the current processing status"""
    return {
        "status": "success",
        "processing": processing_status
    }


@app.get("/api/unprocessed-count")
async def get_unprocessed_count(tenant_id: Optional[str] = None):
    """Get count of unprocessed records"""
    if not neo4j_writer:
        raise HTTPException(status_code=503, detail="Neo4j service unavailable")

    try:
        unprocessed = neo4j_writer.get_unprocessed_raw_data(
            tenant_id=tenant_id,
            limit=1  # Just get count, don't need all records
        )

        # Get actual count
        with neo4j_writer.driver.session() as session:
            where_clause = "r.processed = false"
            params = {}

            if tenant_id:
                where_clause += " AND r.tenant_id = $tenant_id"
                params["tenant_id"] = tenant_id

            query = f"""
            MATCH (r:RawData)
            WHERE {where_clause}
            RETURN count(r) as count
            """

            result = session.run(query, **params)
            count = result.single()["count"]

        return {
            "status": "success",
            "tenant_id": tenant_id,
            "unprocessed_count": count
        }

    except Exception as e:
        logger.error(f"Error getting unprocessed count: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@app.post("/api/process-data")
async def process_data(request: ProcessDataRequest):
    """Process student data and save it to Neo4j"""
    if not neo4j_writer:
        raise HTTPException(status_code=503, detail="Neo4j service unavailable")

    try:
        tenant_id = request.tenant_id
        processed_count = 0

        # Process course ideas
        if request.course_ideas:
            for course_idea in request.course_ideas:
                try:
                    properties = course_idea.dict(exclude={'id'})
                    neo4j_writer.upsert_course_idea(tenant_id, course_idea.id, properties)
                    processed_count += 1
                except Exception as e:
                    logger.error(f"Error processing course idea {course_idea.id}: {str(e)}")

        # Process questions
        if request.questions:
            for question in request.questions:
                try:
                    properties = question.dict(exclude={'id', 'course_idea_id'})
                    neo4j_writer.upsert_question(tenant_id, question.id, question.course_idea_id, properties)
                    processed_count += 1
                except Exception as e:
                    logger.error(f"Error processing question {question.id}: {str(e)}")

        # Process student answers
        if request.student_answers:
            for answer in request.student_answers:
                try:
                    # Make sure student exists
                    neo4j_writer.upsert_student(tenant_id, answer.student_id)

                    # Record the answer
                    properties = answer.dict(
                        exclude={'student_id', 'question_id', 'is_correct', 'time_taken_to_answer'})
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

        return {
            "status": "success",
            "tenant_id": tenant_id,
            "processed_count": processed_count,
            "message": f"Successfully processed {processed_count} items"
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
                except Exception as e:
                    logger.error(f"Error storing pattern in Neo4j: {str(e)}")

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
                logger.error(f"Error saving model to MinIO: {str(e)}")

        return {
            "status": "success",
            "tenant_id": request.tenant_id,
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
    uvicorn.run(
        "api_service:app",
        host=config.FASTAPI_HOST,
        port=config.FASTAPI_PORT,
        reload=config.FASTAPI_DEBUG
    )


if __name__ == "__main__":
    start()
