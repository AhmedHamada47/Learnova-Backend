#!/bin/bash

echo "Starting Learning Analytics Service..."

# Make sure Python can find modules
export PYTHONPATH="${PYTHONPATH}:/app"
echo "PYTHONPATH is set to: $PYTHONPATH"

# Check configuration values
echo "Checking configuration values..."
python /app/src/check_config.py
if [ $? -ne 0 ]; then
    echo "WARNING: Configuration check failed. Proceeding anyway..."
fi

echo "Waiting for Neo4j to be ready..."
max_attempts=30
attempt=0
while [ $attempt -lt $max_attempts ]; do
    if nc -z neo4j 7687; then
        echo "Neo4j is ready!"
        break
    fi
    attempt=$((attempt+1))
    echo "Waiting for Neo4j... ($attempt/$max_attempts)"
    sleep 2
done

echo "Waiting for Spark Master to be ready..."
attempt=0
while [ $attempt -lt $max_attempts ]; do
    if nc -z spark-master 7077; then
        echo "Spark Master is ready!"
        break
    fi
    attempt=$((attempt+1))
    echo "Waiting for Spark Master... ($attempt/$max_attempts)"
    sleep 2
done

# Force MINIO_USE_SSL to be the correct type
export MINIO_USE_SSL="true"

echo "Checking Neo4j database..."
cd /app
python -m src.scripts.check_neo4j_database

if [ $? -ne 0 ]; then
    echo "Failed to check Neo4j database. Waiting 10 seconds and retrying..."
    sleep 10
    python -m src.scripts.check_neo4j_database
fi

echo "Starting Learning Analytics Service and API..."
cd /app
python -m src.start_service
