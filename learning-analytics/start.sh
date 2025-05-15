#!/bin/bash

echo "Starting Learning Analytics Service..."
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

echo "Checking Neo4j database..."
python src/scripts/check_neo4j_database.py

echo "Starting Learning Analytics Service and API..."
cd /app
python src/start_service.py
