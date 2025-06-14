"""
AI Student Insights Service - Main Application

FastAPI application that serves ML models for student weakness identification
and personalized quiz recommendations.
"""

from fastapi import FastAPI, Request, Depends, HTTPException, Header
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse, Response
from contextlib import asynccontextmanager
import uvicorn
from typing import Optional, Dict, Any
from loguru import logger
import asyncio

from config.config import settings
from utils.translation import parse_accept_language, translate_dict
from utils.metrics import (
    get_metrics, update_service_health, calculate_model_drift_task
)
from api.dependencies import get_language
from api.endpoints import (
    weakness_endpoints,
    quiz_endpoints,
    training_endpoints,
    health_endpoints,
    matrix_endpoints
)
from services.kafka_consumer import DebeziumKafkaConsumer
from services.neo4j_client import Neo4jClient
from services.minio_client import MinioClient
from services.spark_processor import SparkProcessor


# Global service instances
kafka_consumer: Optional[DebeziumKafkaConsumer] = None
neo4j_client: Optional[Neo4jClient] = None
minio_client: Optional[MinioClient] = None
spark_processor: Optional[SparkProcessor] = None


@asynccontextmanager
async def lifespan(app: FastAPI):
    """
    Manage application lifecycle
    """
    # Startup
    logger.info("Starting AI Student Insights Service...")
    
    # Initialize services
    global kafka_consumer, neo4j_client, minio_client, spark_processor
    
    try:
        # Initialize clients
        logger.info("Initializing Neo4j client...")
        neo4j_client = Neo4jClient()
        update_service_health("neo4j", True)
        logger.info("Neo4j client initialized successfully")
        
        logger.info("Initializing MinIO client...")
        minio_client = MinioClient()
        update_service_health("minio", True)
        logger.info("MinIO client initialized successfully")
        
        if settings.service.enable_real_time_processing:
            logger.info("Initializing Kafka consumer...")
            kafka_consumer = DebeziumKafkaConsumer()
            kafka_consumer.register_callback('_all', handle_cdc_event)
            kafka_consumer.start_async()
            update_service_health("kafka", True)
            logger.info("Kafka consumer initialized successfully")
            
            logger.info("Initializing Spark processor...")
            spark_processor = SparkProcessor()
            update_service_health("spark", True)
            logger.info("Spark processor initialized successfully")
        
        # Start background tasks
        asyncio.create_task(calculate_model_drift_task())
        
        logger.info("All services initialized successfully")
        
    except Exception as e:
        logger.error(f"Error during startup: {str(e)}")
        logger.error(f"Error type: {type(e).__name__}")
        
        # Log specific service initialization failures
        if "Neo4j" in str(e):
            logger.error("Neo4j initialization failed. The AI service will start in limited mode.")
            logger.error("Please ensure Neo4j is running and accessible at the configured URI.")
            update_service_health("neo4j", False)
            neo4j_client = None  # Set to None so the service can handle gracefully
        else:
            update_service_health("startup", False)
        
        # Don't fail startup completely - let the service start in degraded mode
        logger.warning("Service starting in degraded mode due to initialization failures")
    
    yield
    
    # Shutdown
    logger.info("Shutting down AI Student Insights Service...")
    
    try:
        if kafka_consumer:
            kafka_consumer.stop()
        
        if neo4j_client:
            neo4j_client.close()
        
        if spark_processor:
            spark_processor.stop()
        
        logger.info("All services stopped successfully")
        
    except Exception as e:
        logger.error(f"Error during shutdown: {str(e)}")


# Create FastAPI app
app = FastAPI(
    title="AI Student Insights Service",
    description="Intelligent education service for personalized learning",
    version="1.0.0",
    lifespan=lifespan
)

# Configure CORS
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],  # Configure appropriately for production
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


# Dependency to get preferred language - imported from api.dependencies


# Global exception handler
@app.exception_handler(Exception)
async def global_exception_handler(request: Request, exc: Exception):
    logger.error(f"Unhandled exception: {str(exc)}")
    
    language = parse_accept_language(request.headers.get("accept-language", ""))
    
    error_response = translate_dict({
        "error": "$t:general.error",
        "message": str(exc),
        "status_code": 500
    }, language)
    
    return JSONResponse(
        status_code=500,
        content=error_response
    )


# CDC event handler
def handle_cdc_event(event_data: Dict[str, Any]):
    """Handle CDC events from Kafka"""
    try:
        # Check if Neo4j client is available
        if neo4j_client is None:
            logger.warning("Neo4j client not available, skipping CDC event processing")
            return
        
        # Store raw event in Neo4j
        neo4j_client.store_raw_event(event_data)
        
        # Log progress
        table_name = event_data.get('_table')
        tenant_id = event_data.get('_tenant_id')
        logger.debug(f"Processed CDC event for {table_name} from tenant {tenant_id}")
        
    except Exception as e:
        logger.error(f"Error handling CDC event: {str(e)}")


# Include routers
app.include_router(
    weakness_endpoints.router,
    prefix="/api/v1/weakness",
    tags=["weakness"]
)

app.include_router(
    quiz_endpoints.router,
    prefix="/api/v1/quiz",
    tags=["quiz"]
)

app.include_router(
    training_endpoints.router,
    prefix="/api/v1/training",
    tags=["training"]
)

app.include_router(
    health_endpoints.router,
    prefix="/api/v1/health",
    tags=["health"]
)

app.include_router(
    matrix_endpoints.router,
    prefix="/api/v1",
    tags=["matrix"]
)


# Root endpoint
@app.get("/")
async def root(language: str = Depends(get_language)):
    """Root endpoint with service information"""
    response = translate_dict({
        "service": "$t:general.title",
        "description": "$t:general.description",
        "version": "1.0.0",
        "environment": settings.service.environment,
        "endpoints": {
            "weakness": "/api/v1/weakness",
            "quiz": "/api/v1/quiz",
            "training": "/api/v1/training",
            "health": "/api/v1/health",
            "matrix": "/api/v1/matrix",
            "metrics": "/metrics",
            "docs": "/docs"
        }
    }, language)
    
    return response


# Prometheus metrics endpoint
@app.get("/metrics")
async def metrics():
    """Prometheus metrics endpoint"""
    return Response(
        content=get_metrics(),
        media_type="text/plain"
    )


# Make service instances available to endpoints
@app.middleware("http")
async def inject_services(request: Request, call_next):
    """Inject service instances into request state"""
    request.state.neo4j_client = neo4j_client
    request.state.minio_client = minio_client
    request.state.kafka_consumer = kafka_consumer
    request.state.spark_processor = spark_processor
    
    response = await call_next(request)
    return response


if __name__ == "__main__":
    # Run the application
    uvicorn.run(
        "main:app",
        host=settings.service.api_host,
        port=settings.service.api_port,
        reload=settings.service.debug,
        workers=settings.service.api_workers if not settings.service.debug else 1,
        log_config={
            "version": 1,
            "disable_existing_loggers": False,
            "formatters": {
                "default": {
                    "format": "%(asctime)s - %(name)s - %(levelname)s - %(message)s",
                },
            },
            "handlers": {
                "default": {
                    "formatter": "default",
                    "class": "logging.StreamHandler",
                    "stream": "ext://sys.stdout",
                },
            },
            "root": {
                "level": settings.service.log_level,
                "handlers": ["default"],
            },
        }
    )
