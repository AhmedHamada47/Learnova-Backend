#!/bin/bash

# Start script for ETL Service
# Checks dependencies and starts the service

echo "Starting ETL Service..."

# Check Python version
python_version=$(python --version 2>&1)
echo "Using $python_version"

# Install dependencies if needed
if [ ! -f ".deps_installed" ]; then
    echo "Installing dependencies..."
    pip install -r requirements.txt
    touch .deps_installed
    echo "Dependencies installed."
fi

# Check Neo4j
echo "Checking Neo4j database..."
python src/scripts/check_neo4j_database.py

# Check for Neo4j and MinIO connectivity
echo "Checking service connectivity..."
python src/scripts/test_neo4j_connection.py

# Start the service
echo "Starting ETL Service..."
python src/start_service.py
