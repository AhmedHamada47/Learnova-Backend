FROM python:3.9

# Set working directory
WORKDIR /app

# Install system dependencies
RUN apt-get update && \
    apt-get install -y --no-install-recommends \
    default-jdk \
    netcat-openbsd \
    git \
    curl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Set Java environment variables
ENV JAVA_HOME=/usr/lib/jvm/default-java
ENV PATH=$PATH:$JAVA_HOME/bin

# Set pip configurations
ENV PIP_DEFAULT_TIMEOUT=100 \
    PIP_DISABLE_PIP_VERSION_CHECK=1 \
    PIP_NO_CACHE_DIR=0

# Install Python dependencies first
# Install numpy and scipy from prebuilt wheels
RUN pip install numpy==1.24.3 scipy==1.10.1

# Copy requirements file
COPY requirements.txt .

# Install remaining Python dependencies
RUN pip install -r requirements.txt

# Copy source code
COPY . .

# Create log directory
RUN mkdir -p /var/log/learning-analytics

# Set environment variables
ENV PYTHONUNBUFFERED=1 \
    PYTHONDONTWRITEBYTECODE=1 \
    PYTHONPATH=/app \
    PYSPARK_PYTHON=/usr/local/bin/python \
    PYSPARK_DRIVER_PYTHON=/usr/local/bin/python \
    FASTAPI_HOST=0.0.0.0 \
    FASTAPI_PORT=8001 \
    FASTAPI_DEBUG=true \
    SAVE_RAW_DATA=true \
    MINIO_MODEL_BUCKET=ml-data \
    NEO4J_DATABASE=neo4j \
    SERVICE_NAME="Learning Analytics Service"

# Add diagnostic tools
RUN echo '#!/bin/bash\n\
python -c "import sys; print(\\\\"Python Path:\\\\"); print(\\\\"\\\\n\\\\".join(sys.path))"\n\
python -c "import os; print(\\\\"Environment:\\\\"); for k, v in sorted(os.environ.items()): print(f\\\\"{k}={v}\\\\")"' > /app/diagnose.sh && \
    chmod +x /app/diagnose.sh

# Create health check and startup scripts
RUN echo '#!/bin/bash\n\
echo "Starting Learning Analytics Service..."\n\
\n\
# Make sure Python can find modules\n\
export PYTHONPATH="${PYTHONPATH}:/app"\n\
echo "PYTHONPATH is set to: $PYTHONPATH"\n\
\n\
echo "Testing imports..."\n\
python /app/src/scripts/test_imports.py\n\
\n\
echo "Waiting for Neo4j to be ready..."\n\
max_attempts=30\n\
attempt=0\n\
while [ $attempt -lt $max_attempts ]; do\n\
    if nc -z neo4j 7687; then\n\
        echo "Neo4j is ready!"\n\
        break\n\
    fi\n\
    attempt=$((attempt+1))\n\
    echo "Waiting for Neo4j... ($attempt/$max_attempts)"\n\
    sleep 2\n\
done\n\
\n\
echo "Waiting for Spark Master to be ready..."\n\
attempt=0\n\
while [ $attempt -lt $max_attempts ]; do\n\
    if nc -z spark-master 7077; then\n\
        echo "Spark Master is ready!"\n\
        break\n\
    fi\n\
    attempt=$((attempt+1))\n\
    echo "Waiting for Spark Master... ($attempt/$max_attempts)"\n\
    sleep 2\n\
done\n\
\n\
echo "Checking Neo4j database..."\n\
cd /app\n\
python -m src.scripts.check_neo4j_database\n\
\n\
echo "Starting Learning Analytics Service and API..."\n\
cd /app\n\
python -m src.start_service\n\
' > /app/start.sh && chmod +x /app/start.sh

# Expose port for FastAPI
EXPOSE 8001

# Run the Learning Analytics Service with startup script
CMD ["/app/start.sh"]
