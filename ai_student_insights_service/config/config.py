"""
Configuration management for AI Student Insights Service
"""

import os
from typing import List, Optional
from pydantic import field_validator
from pydantic_settings import BaseSettings, SettingsConfigDict
from loguru import logger
import sys


class KafkaConfig(BaseSettings):
    """Kafka configuration settings"""
    bootstrap_servers: str = "kafka:9092"
    consumer_group: str = "ai-student-insights"
    auto_offset_reset: str = "earliest"
    max_poll_records: int = 500
    topics_pattern: str = "tenant*.public.*"
    
    model_config = SettingsConfigDict(
        env_prefix="KAFKA_",
        protected_namespaces=()
    )


class SparkConfig(BaseSettings):
    """Spark configuration settings - OPTIMIZED FOR PERFORMANCE"""
    master_url: str = "spark://spark-master:7077"
    app_name: str = "AIStudentInsights"
    executor_memory: str = "4g"  # Increased from 2g
    executor_cores: int = 4  # Increased from 2
    driver_memory: str = "2g"  # Added driver memory
    max_result_size: str = "1g"  # Added result size limit
    checkpoint_dir: str = "/tmp/spark-checkpoints"
    batch_duration_seconds: int = 30  # Increased for better throughput
    
    # Performance optimizations
    sql_adaptive_enabled: bool = True
    sql_adaptive_coalesce_partitions_enabled: bool = True
    serializer: str = "org.apache.spark.serializer.KryoSerializer"
    
    # Memory optimizations
    executor_memory_fraction: float = 0.8
    storage_memory_fraction: float = 0.5
    
    model_config = SettingsConfigDict(
        env_prefix="SPARK_",
        protected_namespaces=()
    )


class Neo4jConfig(BaseSettings):
    """Neo4j configuration settings"""
    uri: str = "bolt://neo4j:7687"
    username: str = "neo4j"
    password: str = "password"
    database: str = "neo4j"
    max_connection_lifetime: int = 3600
    max_connection_pool_size: int = 50
    
    model_config = SettingsConfigDict(
        env_prefix="NEO4J_",
        protected_namespaces=()
    )


class MinioConfig(BaseSettings):
    """MinIO configuration settings"""
    endpoint: str = "minio:9000"
    access_key: str = "minioadmin"
    secret_key: str = "minioadmin"
    secure: bool = False
    bucket: str = "ml-data"  # Renamed from model_bucket
    region: str = "us-east-1"
    
    model_config = SettingsConfigDict(
        env_prefix="MINIO_",
        protected_namespaces=()
    )


class RedisConfig(BaseSettings):
    """Redis configuration settings"""
    host: str = "redis"
    port: int = 6379
    password: Optional[str] = None
    db: int = 0
    decode_responses: bool = True
    
    model_config = SettingsConfigDict(
        env_prefix="REDIS_",
        protected_namespaces=()
    )


class PrometheusConfig(BaseSettings):
    """Prometheus configuration settings"""
    enabled: bool = True
    port: int = 8000
    path: str = "/metrics"
    
    model_config = SettingsConfigDict(
        env_prefix="PROMETHEUS_",
        protected_namespaces=()
    )


class ServiceConfig(BaseSettings):
    """General service configuration"""
    service_name: str = "ai-student-insights"
    environment: str = "development"
    debug: bool = True
    log_level: str = "DEBUG"
    api_port: int = 8001
    api_host: str = "0.0.0.0"
    api_workers: int = 4
    
    # Feature flags
    enable_real_time_processing: bool = True
    enable_batch_processing: bool = True
    enable_incremental_learning: bool = True
    
    # Model parameters (renamed to avoid conflicts) - PERFORMANCE OPTIMIZED
    ml_model_update_interval_hours: int = 24  # Renamed from model_update_interval_hours
    min_students_for_clustering: int = 10  # Increased for better clustering
    max_clusters: int = 8  # Reduced to limit computation
    
    # Performance tuning parameters
    max_students_per_batch: int = 500  # Limit batch size for memory
    enable_performance_caching: bool = True
    cache_ttl_minutes: int = 30
    max_clustering_iterations: int = 5  # Limit iterations
    
    # Supported languages
    supported_languages: str = "en,ar"  # Changed to string to avoid JSON parsing
    default_language: str = "en"
    
    @field_validator("log_level")
    @classmethod
    def validate_log_level(cls, v):
        """Ensure log level is uppercase"""
        if isinstance(v, str):
            level = v.upper()
            valid_levels = ['TRACE', 'DEBUG', 'INFO', 'SUCCESS', 'WARNING', 'ERROR', 'CRITICAL']
            return level if level in valid_levels else 'INFO'
        return 'INFO'
    
    @field_validator("supported_languages")
    @classmethod
    def validate_languages(cls, v):
        if isinstance(v, str):
            languages = [lang.strip() for lang in v.split(",")]
        else:
            languages = v
        if not languages:
            raise ValueError("At least one language must be supported")
        return languages
    
    model_config = SettingsConfigDict(
        env_prefix="SERVICE_",
        protected_namespaces=()
    )


class Settings:
    """Main settings class that combines all configurations"""
    
    def __init__(self):
        self.kafka = KafkaConfig()
        self.spark = SparkConfig()
        self.neo4j = Neo4jConfig()
        self.minio = MinioConfig()
        self.redis = RedisConfig()
        self.prometheus = PrometheusConfig()
        self.service = ServiceConfig()
        
        # Configure logging
        self._configure_logging()
    
    def _configure_logging(self):
        """Configure loguru logging"""
        logger.remove()  # Remove default handler
        
        # Ensure log level is uppercase and valid
        log_level_raw = getattr(self.service, 'log_level', 'INFO')
        log_level = str(log_level_raw).upper()
        valid_levels = ['TRACE', 'DEBUG', 'INFO', 'SUCCESS', 'WARNING', 'ERROR', 'CRITICAL']
        if log_level not in valid_levels:
            log_level = 'INFO'
        
        # Ensure logs directory exists
        import os
        os.makedirs('logs', exist_ok=True)
        
        # Add console handler with color
        logger.add(
            sys.stdout,
            format="<green>{time:YYYY-MM-DD HH:mm:ss}</green> | <level>{level: <8}</level> | <cyan>{name}</cyan>:<cyan>{function}</cyan>:<cyan>{line}</cyan> - <level>{message}</level>",
            level=log_level,
            colorize=True
        )
        
        # Add file handler with rotation (with error handling)
        try:
            logger.add(
                "logs/ai_student_insights_{time}.log",
                rotation="500 MB",
                retention="10 days",
                level=log_level,
                format="{time:YYYY-MM-DD HH:mm:ss} | {level: <8} | {name}:{function}:{line} - {message}"
            )
            
            # Add error file handler
            logger.add(
                "logs/errors_{time}.log",
                rotation="500 MB",
                retention="30 days",
                level="ERROR",
                format="{time:YYYY-MM-DD HH:mm:ss} | {level: <8} | {name}:{function}:{line} - {message}"
            )
        except Exception as e:
            # If file logging fails, just continue with console logging
            logger.warning(f"Could not set up file logging: {e}")
    
    def get_kafka_topics(self) -> List[str]:
        """Get list of Kafka topics to consume"""
        tables = [
            "users", 
            "questions", 
            "course_ideas", 
            "online_passed_exams", 
            "online_exam_student_answers",  # CRITICAL: Added missing table for performance data
            "choices"
        ]
        topics = []
        
        # Generate topics for each tenant (1-10 for now, can be made dynamic)
        for tenant_id in range(1, 11):
            for table in tables:
                topics.append(f"tenant{tenant_id}.public.{table}")
        
        return topics


# Create global settings instance
settings = Settings()

# Export configurations
__all__ = [
    "settings",
    "KafkaConfig",
    "SparkConfig",
    "Neo4jConfig",
    "MinioConfig",
    "RedisConfig",
    "PrometheusConfig",
    "ServiceConfig"
]
