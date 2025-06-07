"""
Health Check Endpoints

API endpoints for service health monitoring and readiness checks.
"""

from fastapi import APIRouter, Request, Depends
from pydantic import BaseModel
from typing import Dict, Any, List, Optional
from loguru import logger
from datetime import datetime

from utils.translation import translate_dict
from utils.metrics import track_request_metrics
from api.dependencies import get_language


router = APIRouter()


class ServiceStatus(BaseModel):
    """Service status model"""
    name: str
    status: str
    message: Optional[str] = None


class HealthResponse(BaseModel):
    """Health check response model"""
    status: str
    timestamp: str
    version: str
    environment: str
    services: List[ServiceStatus]


class ReadinessResponse(BaseModel):
    """Readiness check response model"""
    ready: bool
    timestamp: str
    checks: Dict[str, bool]
    message: Optional[str] = None


@router.get("/health", response_model=HealthResponse)
@track_request_metrics("GET", "/health/health")
async def health_check(
    req: Request,
    language: str = Depends(get_language)
):
    """
    Health check endpoint
    
    Returns the overall health status of the service and its dependencies.
    """
    try:
        services_status = []
        overall_status = "healthy"
        
        # Check Neo4j
        try:
            if req.state.neo4j_client and req.state.neo4j_client.driver:
                with req.state.neo4j_client.driver.session() as session:
                    result = session.run("RETURN 1 as test")
                    test_result = result.single()
                    if test_result and test_result['test'] == 1:
                        services_status.append(ServiceStatus(
                            name="neo4j",
                            status="connected",
                            message="Database connection active"
                        ))
                    else:
                        services_status.append(ServiceStatus(
                            name="neo4j",
                            status="error",
                            message="Database query failed"
                        ))
                        overall_status = "unhealthy"
            else:
                services_status.append(ServiceStatus(
                    name="neo4j",
                    status="disconnected",
                    message="Neo4j client not initialized or driver not available"
                ))
                overall_status = "degraded"
        except Exception as e:
            services_status.append(ServiceStatus(
                name="neo4j",
                status="error",
                message=f"Neo4j connection error: {str(e)}"
            ))
            overall_status = "unhealthy"
        
        # Check MinIO
        try:
            if req.state.minio_client and req.state.minio_client.client:
                req.state.minio_client.client.list_buckets()
                services_status.append(ServiceStatus(
                    name="minio",
                    status=translate_dict({"status": "$t:general.connected"}, language)["status"]
                ))
            else:
                services_status.append(ServiceStatus(
                    name="minio",
                    status=translate_dict({"status": "$t:general.disconnected"}, language)["status"]
                ))
                overall_status = "degraded"
        except Exception as e:
            services_status.append(ServiceStatus(
                name="minio",
                status=translate_dict({"status": "$t:general.error"}, language)["status"],
                message=str(e)
            ))
            overall_status = "unhealthy"
        
        # Check Kafka (if enabled)
        if req.state.kafka_consumer:
            try:
                if req.state.kafka_consumer.running:
                    services_status.append(ServiceStatus(
                        name="kafka",
                        status=translate_dict({"status": "$t:general.connected"}, language)["status"]
                    ))
                else:
                    services_status.append(ServiceStatus(
                        name="kafka",
                        status=translate_dict({"status": "$t:general.disconnected"}, language)["status"]
                    ))
                    overall_status = "degraded"
            except Exception as e:
                services_status.append(ServiceStatus(
                    name="kafka",
                    status=translate_dict({"status": "$t:general.error"}, language)["status"],
                    message=str(e)
                ))
        
        # Check Spark (if enabled)
        if req.state.spark_processor:
            try:
                if req.state.spark_processor.spark:
                    services_status.append(ServiceStatus(
                        name="spark",
                        status=translate_dict({"status": "$t:general.connected"}, language)["status"]
                    ))
                else:
                    services_status.append(ServiceStatus(
                        name="spark",
                        status=translate_dict({"status": "$t:general.disconnected"}, language)["status"]
                    ))
            except Exception:
                services_status.append(ServiceStatus(
                    name="spark",
                    status=translate_dict({"status": "$t:general.disconnected"}, language)["status"]
                ))
        
        from config.config import settings
        
        return HealthResponse(
            status=overall_status,
            timestamp=datetime.now().isoformat(),
            version="1.0.0",
            environment=settings.service.environment,
            services=services_status
        )
        
    except Exception as e:
        logger.error(f"Error in health check: {str(e)}")
        return HealthResponse(
            status="unhealthy",
            timestamp=datetime.now().isoformat(),
            version="1.0.0",
            environment="unknown",
            services=[]
        )


@router.get("/ready", response_model=ReadinessResponse)
@track_request_metrics("GET", "/health/ready")
async def readiness_check(
    req: Request,
    language: str = Depends(get_language)
):
    """
    Readiness check endpoint
    
    Determines if the service is ready to accept traffic.
    """
    try:
        checks = {
            "neo4j": False,
            "minio": False,
            "models_loaded": False
        }
        
        # Check Neo4j
        try:
            if req.state.neo4j_client and req.state.neo4j_client.driver:
                with req.state.neo4j_client.driver.session() as session:
                    session.run("RETURN 1")
                checks["neo4j"] = True
        except Exception:
            pass
        
        # Check MinIO
        try:
            if req.state.minio_client and req.state.minio_client.client:
                req.state.minio_client.client.list_buckets()
                checks["minio"] = True
        except Exception:
            pass
        
        # Check if at least one model is available (simplified check)
        try:
            if req.state.minio_client:
                # Check for any model in tenant 1 (example)
                latest = req.state.minio_client.get_latest_model("weakness_identifier", "1")
                if latest:
                    checks["models_loaded"] = True
        except Exception:
            pass
        
        # Service is ready if critical dependencies are available
        is_ready = checks["neo4j"] and checks["minio"]
        
        message = None
        if not is_ready:
            message = translate_dict({"msg": "$t:general.not_ready"}, language)["msg"]
        else:
            message = translate_dict({"msg": "$t:general.ready"}, language)["msg"]
        
        return ReadinessResponse(
            ready=is_ready,
            timestamp=datetime.now().isoformat(),
            checks=checks,
            message=message
        )
        
    except Exception as e:
        logger.error(f"Error in readiness check: {str(e)}")
        return ReadinessResponse(
            ready=False,
            timestamp=datetime.now().isoformat(),
            checks={},
            message=str(e)
        )


@router.get("/liveness")
@track_request_metrics("GET", "/health/liveness")
async def liveness_check():
    """
    Liveness check endpoint
    
    Simple check to verify the service is running.
    """
    return {
        "status": "alive",
        "timestamp": datetime.now().isoformat()
    }


@router.get("/info")
@track_request_metrics("GET", "/health/info")
async def service_info(
    req: Request,
    language: str = Depends(get_language)
):
    """
    Service information endpoint
    
    Returns detailed information about the service configuration and capabilities.
    """
    from config.config import settings
    
    info = {
        "service": translate_dict({"name": "$t:general.title"}, language)["name"],
        "version": "1.0.0",
        "environment": settings.service.environment,
        "features": {
            "real_time_processing": settings.service.enable_real_time_processing,
            "batch_processing": settings.service.enable_batch_processing,
            "incremental_learning": settings.service.enable_incremental_learning
        },
        "supported_languages": settings.service.supported_languages,
        "default_language": settings.service.default_language,
        "models": {
            "weakness_identifier": {
                "enabled": True,
                "min_students_required": settings.service.min_students_for_clustering,
                "max_clusters": settings.service.max_clusters
            },
            "quiz_recommender": {
                "enabled": True,
                "default_questions": 5,
                "max_questions": 20
            }
        },
        "api": {
            "host": settings.service.api_host,
            "port": settings.service.api_port,
            "workers": settings.service.api_workers
        }
    }
    
    return info
