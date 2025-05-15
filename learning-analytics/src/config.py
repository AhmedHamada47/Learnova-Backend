import os

# Kafka configuration
KAFKA_BOOTSTRAP_SERVERS = os.environ.get("KAFKA_BOOTSTRAP_SERVERS", "kafka:9092")
KAFKA_CONSUMER_GROUP = "weakness-identifier-consumer"
KAFKA_AUTO_OFFSET_RESET = "earliest"

# Topics to track (based on CdcConnectorService tracked tables)
TRACKED_TOPICS = [
    "questions",
    "static_questions",
    "choices",
    "exam_items",
    "course_ideas",
    "online_passed_exams",
    "random_questions_groups",
    "online_exam_student_answers"
]

# Spark configuration
SPARK_MASTER_URL = os.environ.get("SPARK_MASTER_URL", "spark://spark-master:7077")
SPARK_APP_NAME = "StudentWeaknessIdentifier"
SPARK_EXECUTOR_MEMORY = "2g"
SPARK_EXECUTOR_CORES = "2"

# Neo4j configuration
NEO4J_URI = os.environ.get("NEO4J_URI", "bolt://neo4j:7687")
NEO4J_USERNAME = os.environ.get("NEO4J_USERNAME", "neo4j")
NEO4J_PASSWORD = os.environ.get("NEO4J_PASSWORD", "password")
NEO4J_DATABASE = os.environ.get("NEO4J_DATABASE", "neo4j")

# MinIO configuration
MINIO_ENDPOINT = os.environ.get("MINIO_ENDPOINT", "minio")
MINIO_PORT = int(os.environ.get("MINIO_PORT", 9000))
MINIO_ACCESS_KEY = os.environ.get("MINIO_ACCESS_KEY", "minioadmin")
MINIO_SECRET_KEY = os.environ.get("MINIO_SECRET_KEY", "minioadmin")
MINIO_USE_SSL = os.environ.get("MINIO_USE_SSL", "false").lower() == "true"
MINIO_MODEL_BUCKET = os.environ.get("MINIO_MODEL_BUCKET", "models")

# FastAPI configuration
FASTAPI_HOST = os.environ.get("FASTAPI_HOST", "0.0.0.0")
FASTAPI_PORT = int(os.environ.get("FASTAPI_PORT", 8001))
FASTAPI_DEBUG = os.environ.get("FASTAPI_DEBUG", "true").lower() == "true"

# ML model configuration
CLUSTERING_N_CLUSTERS = 3  # Number of clusters for student grouping
MIN_SAMPLES_PER_COURSE_IDEA = 5  # Minimum samples needed for a course idea to be included
FEATURE_UPDATE_INTERVAL = 60 * 60  # Rebuild features every hour (in seconds)
MODEL_UPDATE_INTERVAL = 24 * 60 * 60  # Retrain model every day (in seconds)
BATCH_PROCESSING_INTERVAL = 7 * 24 * 60 * 60  # Process batches weekly (in seconds)
BATCH_PROCESSING_MAX_RECORDS = 1000  # Maximum records to process in one batch
SAVE_RAW_DATA = True  # Whether to save raw data in Neo4j for batch processing
