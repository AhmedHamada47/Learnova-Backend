# GP-ESS Learning Analytics Service

An advanced learning analytics service for the GP-ESS educational platform that provides insights into student performance and personalized learning recommendations.

## Overview

The GP-ESS Learning Analytics Service uses machine learning to analyze student performance data and provide actionable insights for teachers and adaptive learning experiences for students. It integrates with the main GP-ESS platform through change data capture (CDC) from PostgreSQL databases to track student activities in real time.

## Key Components

### Machine Learning Models

1. **Student Weakness Identifier** - Identifies patterns of weaknesses across students using unsupervised learning
   - Groups students with similar performance issues
   - Identifies specific concepts students struggle with
   - Provides targeted recommendations for educators

2. **Quiz Recommender** - Generates personalized quiz recommendations based on student performance
   - Tailors content difficulty to student ability
   - Focuses on areas needing improvement
   - Balances learning progression with knowledge reinforcement

### Infrastructure

- **FastAPI Service** - Provides REST API endpoints for model predictions
- **ETL Pipeline** - Processes data from Kafka streams via CDC from tenant databases
- **Neo4j Database** - Stores relationships and patterns for analytics
- **MinIO Storage** - Persists trained models and performance data
- **Spark Processing** - Handles distributed data processing for large datasets

## System Architecture

```
┌─────────────────┐     ┌──────────────┐     ┌────────────────┐
│ Tenant Database │────▶│ CDC (Debezium)│────▶│ Kafka Streams  │
└─────────────────┘     └──────────────┘     └────────────────┘
                                                      │
                                                      ▼
┌─────────────────┐     ┌──────────────┐     ┌────────────────┐
│ FastAPI Service │◀────│ ML Models    │◀────│ Spark Processor│
└─────────────────┘     └──────────────┘     └────────────────┘
        │                      │                     │
        │                      │                     │
        ▼                      ▼                     ▼
┌─────────────────┐     ┌──────────────┐     ┌────────────────┐
│ GP-ESS Platform │     │ Neo4j Graph  │     │ MinIO Storage  │
└─────────────────┘     └──────────────┘     └────────────────┘
```

## Getting Started

### Prerequisites

- Docker and Docker Compose
- Neo4j Graph Database
- Apache Kafka
- Apache Spark
- MinIO Object Storage
- PostgreSQL with logical replication enabled

### Installation

1. Clone the repository
   ```bash
   git clone https://github.com/yourusername/gp-ess-learning-analytics.git
   cd gp-ess-learning-analytics
   ```

2. Configure environment variables
   ```bash
   cp .env.example .env
   # Edit .env file with your configuration settings
   ```

3. Start the services
   ```bash
   docker-compose up -d
   ```

### Usage

#### API Endpoints

- **Student Weakness Identification**
  - `POST /api/identify-weaknesses`
  - `GET /api/weakness-patterns/{tenant_id}`

- **Quiz Recommendations**
  - `POST /api/recommend-quiz`
  - `GET /api/quiz-recommendations/{student_id}`

- **Data Processing**
  - `POST /api/process-data`

## Documentation

Detailed documentation for each component is available in the `/docs` directory:

- [Student Weakness Identifier](docs/weakness_identifier.md)
- [Quiz Recommender](docs/quiz_recommender.md)

## Development

### Project Structure

```
gp-ess-learning-analytics/
├── docs/               # Documentation
├── src/                # Source code
│   ├── models/         # ML models
│   │   ├── quiz_recommender/
│   │   └── weakness_identifier.py
│   ├── api_service.py  # FastAPI service
│   ├── config.py       # Configuration settings
│   ├── kafka_consumer.py
│   ├── main.py         # ETL pipeline
│   ├── minio_client.py
│   ├── neo4j_writer.py
│   ├── spark_processor.py
│   └── start_service.py
├── Dockerfile
└── requirements.txt
```

### Adding a New Model

1. Create a new model file in `src/models/`
2. Implement model training and prediction logic
3. Add appropriate API endpoints in `api_service.py`
4. Update documentation in `docs/`
5. Add appropriate tests

## Technologies Used

- **Python 3.8+**
- **FastAPI** - Web framework for APIs
- **Apache Kafka** - Event streaming platform
- **Apache Spark** - Distributed computing
- **Neo4j** - Graph database
- **scikit-learn** - Machine learning algorithms
- **pandas** - Data manipulation
- **MinIO** - Object storage
- **Docker** - Containerization
