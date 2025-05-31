"""
Prometheus Metrics Collection for Monitoring

Provides custom metrics for ML-specific monitoring including model drift
detection and feature distribution tracking.
"""

from prometheus_client import Counter, Histogram, Gauge, Info, generate_latest
from prometheus_client.core import CollectorRegistry
from functools import wraps
import time
from typing import Callable, Any, Dict
from loguru import logger

from config.config import settings


# Create a custom registry
registry = CollectorRegistry()

# Request metrics
request_count = Counter(
    'ai_student_insights_requests_total',
    'Total number of requests',
    ['method', 'endpoint', 'status'],
    registry=registry
)

request_latency = Histogram(
    'ai_student_insights_request_latency_seconds',
    'Request latency in seconds',
    ['method', 'endpoint'],
    registry=registry
)

# Model metrics
model_prediction_count = Counter(
    'ai_student_insights_model_predictions_total',
    'Total number of model predictions',
    ['model_type', 'tenant_id'],
    registry=registry
)

model_prediction_latency = Histogram(
    'ai_student_insights_model_prediction_latency_seconds',
    'Model prediction latency in seconds',
    ['model_type'],
    registry=registry
)

model_accuracy = Gauge(
    'ai_student_insights_model_accuracy',
    'Model accuracy score',
    ['model_type', 'tenant_id'],
    registry=registry
)

# Data processing metrics
kafka_messages_processed = Counter(
    'ai_student_insights_kafka_messages_processed_total',
    'Total number of Kafka messages processed',
    ['topic', 'table'],
    registry=registry
)

spark_batch_processing_time = Histogram(
    'ai_student_insights_spark_batch_processing_seconds',
    'Spark batch processing time in seconds',
    ['job_type'],
    registry=registry
)

# Feature drift metrics
feature_drift_score = Gauge(
    'ai_student_insights_feature_drift_score',
    'Feature drift score (0-1)',
    ['feature_name', 'tenant_id'],
    registry=registry
)

# Student performance metrics
average_student_performance = Gauge(
    'ai_student_insights_average_student_performance',
    'Average student performance percentage',
    ['tenant_id', 'course_id'],
    registry=registry
)

weakness_patterns_identified = Gauge(
    'ai_student_insights_weakness_patterns_count',
    'Number of weakness patterns identified',
    ['tenant_id', 'severity'],
    registry=registry
)

quiz_recommendations_generated = Counter(
    'ai_student_insights_quiz_recommendations_total',
    'Total number of quiz recommendations generated',
    ['tenant_id', 'course_id'],
    registry=registry
)

# Service health metrics
service_health = Gauge(
    'ai_student_insights_service_health',
    'Service health status (1=healthy, 0=unhealthy)',
    ['component'],
    registry=registry
)

# Service info
service_info = Info(
    'ai_student_insights_service_info',
    'Service information',
    registry=registry
)

# Initialize service info
service_info.info({
    'version': '1.0.0',
    'environment': settings.service.environment,
    'service_name': settings.service.service_name
})


def track_request_metrics(method: str, endpoint: str):
    """
    Decorator to track request metrics
    
    Args:
        method: HTTP method
        endpoint: API endpoint
    """
    def decorator(func: Callable) -> Callable:
        @wraps(func)
        async def async_wrapper(*args, **kwargs) -> Any:
            start_time = time.time()
            status = "success"
            
            try:
                result = await func(*args, **kwargs)
                return result
            except Exception as e:
                status = "error"
                raise
            finally:
                # Record metrics
                request_count.labels(method=method, endpoint=endpoint, status=status).inc()
                request_latency.labels(method=method, endpoint=endpoint).observe(
                    time.time() - start_time
                )
        
        @wraps(func)
        def sync_wrapper(*args, **kwargs) -> Any:
            start_time = time.time()
            status = "success"
            
            try:
                result = func(*args, **kwargs)
                return result
            except Exception as e:
                status = "error"
                raise
            finally:
                # Record metrics
                request_count.labels(method=method, endpoint=endpoint, status=status).inc()
                request_latency.labels(method=method, endpoint=endpoint).observe(
                    time.time() - start_time
                )
        
        # Return appropriate wrapper based on function type
        if asyncio.iscoroutinefunction(func):
            return async_wrapper
        else:
            return sync_wrapper
    
    return decorator


def track_model_prediction(model_type: str, tenant_id: str):
    """
    Decorator to track model prediction metrics
    
    Args:
        model_type: Type of model (weakness_identifier, quiz_recommender)
        tenant_id: Tenant ID
    """
    def decorator(func: Callable) -> Callable:
        @wraps(func)
        def wrapper(*args, **kwargs) -> Any:
            start_time = time.time()
            
            try:
                result = func(*args, **kwargs)
                
                # Record metrics
                model_prediction_count.labels(
                    model_type=model_type,
                    tenant_id=tenant_id
                ).inc()
                
                model_prediction_latency.labels(
                    model_type=model_type
                ).observe(time.time() - start_time)
                
                return result
                
            except Exception as e:
                logger.error(f"Error in model prediction: {str(e)}")
                raise
        
        return wrapper
    
    return decorator


def update_model_accuracy(model_type: str, tenant_id: str, accuracy: float):
    """Update model accuracy metric"""
    model_accuracy.labels(model_type=model_type, tenant_id=tenant_id).set(accuracy)


def increment_kafka_messages(topic: str, table: str, count: int = 1):
    """Increment Kafka messages processed counter"""
    kafka_messages_processed.labels(topic=topic, table=table).inc(count)


def record_spark_processing_time(job_type: str, processing_time: float):
    """Record Spark batch processing time"""
    spark_batch_processing_time.labels(job_type=job_type).observe(processing_time)


def update_feature_drift(feature_name: str, tenant_id: str, drift_score: float):
    """Update feature drift score"""
    feature_drift_score.labels(
        feature_name=feature_name,
        tenant_id=tenant_id
    ).set(drift_score)


def update_student_performance(tenant_id: str, course_id: str, avg_performance: float):
    """Update average student performance"""
    average_student_performance.labels(
        tenant_id=tenant_id,
        course_id=course_id
    ).set(avg_performance)


def update_weakness_patterns(tenant_id: str, patterns_by_severity: Dict[str, int]):
    """Update weakness patterns count by severity"""
    for severity, count in patterns_by_severity.items():
        weakness_patterns_identified.labels(
            tenant_id=tenant_id,
            severity=severity
        ).set(count)


def increment_quiz_recommendations(tenant_id: str, course_id: str):
    """Increment quiz recommendations counter"""
    quiz_recommendations_generated.labels(
        tenant_id=tenant_id,
        course_id=course_id
    ).inc()


def update_service_health(component: str, is_healthy: bool):
    """Update service health status"""
    service_health.labels(component=component).set(1 if is_healthy else 0)


def get_metrics() -> bytes:
    """
    Generate Prometheus metrics
    
    Returns:
        Metrics in Prometheus format
    """
    return generate_latest(registry)


# Background task to calculate model drift
async def calculate_model_drift_task():
    """Background task to calculate and update model drift metrics"""
    while True:
        try:
            # This would be implemented with actual drift calculation logic
            # For now, just a placeholder
            logger.debug("Calculating model drift...")
            
            # Example drift calculation (would be replaced with real logic)
            # update_feature_drift("accuracy", "tenant1", 0.05)
            
            await asyncio.sleep(3600)  # Run every hour
            
        except Exception as e:
            logger.error(f"Error in drift calculation task: {str(e)}")
            await asyncio.sleep(60)  # Retry after 1 minute


# Export metrics functions
__all__ = [
    "track_request_metrics",
    "track_model_prediction",
    "update_model_accuracy",
    "increment_kafka_messages",
    "record_spark_processing_time",
    "update_feature_drift",
    "update_student_performance",
    "update_weakness_patterns",
    "increment_quiz_recommendations",
    "update_service_health",
    "get_metrics",
    "calculate_model_drift_task"
]

# Import asyncio at the end to avoid circular imports
import asyncio
