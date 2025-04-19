# Learning Analytics Service

This service is part of the GP-ESS (Educational Support System) project. It analyzes student performance data, identifies learning patterns through machine learning, and provides actionable insights to educators.

## Overview

The Learning Analytics Service:

1. **Consumes** student performance data from Kafka topics (populated by Debezium)
2. **Processes** the data using PySpark to calculate feature matrices
3. **Identifies** patterns of student weaknesses using unsupervised learning
4. **Stores** results in Neo4j as a knowledge graph
5. **Updates** features and models incrementally
6. **Saves** raw data for batch processing
7. **Exposes** API endpoints for model access
8. **Stores** trained models in MinIO

## Architecture

- **Kafka Consumer**: Reads data from Debezium-populated Kafka topics
- **Spark Processor**: Transforms raw data into features and applies the model
- **Neo4j Writer**: Stores data and results in Neo4j graph database
- **Student Weakness Identifier Model**: Incremental learning model to identify student weakness patterns
- **FastAPI Service**: Exposes API endpoints for model access
- **MinIO Storage**: Stores trained models for persistence and versioning
- **Batch Processor**: Weekly processing of unprocessed data

## Setup and Deployment

The service is containerized and part of the docker-compose file. To build and run:

```bash
# Build and start the entire stack
docker-compose up -d

# View logs for the Learning Analytics Service
docker-compose logs -f learning-analytics
```

## Data Flow

### Input Data

The Learning Analytics Service consumes data from the following Kafka topics:

- `tenant{id}.public.questions`
- `tenant{id}.public.static_questions`
- `tenant{id}.public.choices`
- `tenant{id}.public.exam_items`
- `tenant{id}.public.course_ideas`
- `tenant{id}.public.online_passed_exams`
- `tenant{id}.public.random_questions_groups`
- `tenant{id}.public.online_exam_student_answers`

### Processing Pipeline

1. Raw data is consumed from Kafka and saved to Neo4j with `processed` flag
2. Data is processed and transformed into a student-course_idea performance matrix
3. Features are calculated for each student-course_idea pair
4. Clustering is applied to identify groups of students with similar weaknesses
5. Weakness patterns are identified and stored in Neo4j
6. Models are saved to MinIO for persistence and versioning
7. Unprocessed data is batch processed weekly

### Neo4j Graph Structure

The resulting knowledge graph in Neo4j has the following structure:

- `Student` nodes: Representing individual students
- `CourseIdea` nodes: Representing educational concepts
- `Question` nodes: Representing assessment questions
- `WeaknessPattern` nodes: Representing identified patterns of weaknesses
- `RawData` nodes: Representing raw data for batch processing
- Relationships:
  - `ANSWERED` between Student and Question
  - `BELONGS_TO_CONCEPT` between Question and CourseIdea
  - `HAS_WEAKNESS` between Student and WeaknessPattern
  - `INVOLVES_CONCEPT` between WeaknessPattern and CourseIdea
  - `BELONGS_TO` between Student/Question/CourseIdea/WeaknessPattern/RawData and Tenant

## API Endpoints

The FastAPI service exposes the following endpoints:

- **GET** `/api/health`: Health check endpoint
- **POST** `/api/process-data`: Process student data and save it to Neo4j
- **POST** `/api/identify-weaknesses`: Identify weakness patterns in student performance data
- **GET** `/api/weakness-patterns/{tenant_id}`: Get weakness patterns for a tenant from Neo4j

## Incremental Learning

The Student Weakness Identifier model supports incremental learning:

1. The model is initially trained on available data
2. New data can be incorporated without retraining the entire model
3. The model tracks the amount of data it has seen
4. When significant new data arrives, a full retraining is triggered
5. Data and patterns can be flagged for special processing or review

## Batch Processing

Raw data is saved to Neo4j with the following flags:

- `processed`: Whether the data has been processed
- `flagged`: Whether the data has been flagged for review

Batch processing runs weekly to:

1. Retrieve unprocessed data from Neo4j
2. Process the data through the normal pipeline
3. Mark the data as processed
4. Update features and models with the new data

## Configuration

The service can be configured through environment variables:

- `KAFKA_BOOTSTRAP_SERVERS`: Kafka connection string (default: `kafka:9092`)
- `SPARK_MASTER_URL`: Spark master URL (default: `spark://spark-master:7077`)
- `NEO4J_URI`: Neo4j connection URI (default: `bolt://neo4j:7687`)
- `NEO4J_USERNAME`: Neo4j username (default: `neo4j`)
- `NEO4J_PASSWORD`: Neo4j password (default: `password`)
- `NEO4J_DATABASE`: Neo4j database name (default: `neo4j`)
- `MINIO_ENDPOINT`: MinIO endpoint (default: `minio`)
- `MINIO_PORT`: MinIO port (default: `9000`)
- `MINIO_ACCESS_KEY`: MinIO access key (default: `minioadmin`)
- `MINIO_SECRET_KEY`: MinIO secret key (default: `minioadmin`)
- `MINIO_USE_SSL`: Whether to use SSL for MinIO (default: `false`)
- `MINIO_MODEL_BUCKET`: MinIO bucket for models (default: `models`)
- `FASTAPI_HOST`: FastAPI host (default: `0.0.0.0`)
- `FASTAPI_PORT`: FastAPI port (default: `8000`)
- `FASTAPI_DEBUG`: Whether to run FastAPI in debug mode (default: `true`)
- `SAVE_RAW_DATA`: Whether to save raw data in Neo4j for batch processing (default: `true`)
- `BATCH_PROCESSING_INTERVAL`: Batch processing interval in seconds (default: 7 days)
- `BATCH_PROCESSING_MAX_RECORDS`: Maximum records to process in one batch (default: 1000)

Additional configuration can be found in `src/config.py`.

## Running the Service

To start the service, run:

```bash
# Run with the startup script
python src/start_service.py

# Or run the components separately
python src/scripts/check_neo4j_database.py  # Check and initialize Neo4j database
python src/main.py                         # Start data processing service
python src/api_service.py                  # Start API service
```

## Troubleshooting

Common issues and solutions:

- **Kafka connection errors**: Ensure Kafka and Zookeeper are running
- **Spark connection errors**: Check Spark master and worker logs
- **Neo4j errors**: Ensure Neo4j is running and credentials are correct
- **No data in Neo4j**: Verify Debezium connectors are running and topics exist
- **MinIO errors**: Ensure MinIO is running and bucket exists
- **API service not responding**: Check API service logs and ensure service is running
