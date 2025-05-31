# Use Python 3.9 image as base
FROM python:3.9

# Set working directory
WORKDIR /app

# Install system dependencies for Spark and other requirements
RUN apt-get update && apt-get install -y \
    openjdk-17-jre-headless \
    curl \
    gcc \
    g++ \
    python3-dev \
    && rm -rf /var/lib/apt/lists/*

# Set JAVA_HOME
ENV JAVA_HOME=/usr/lib/jvm/java-17-openjdk-amd64
ENV PATH="${JAVA_HOME}/bin:${PATH}"

# Create non-root user
RUN useradd -m -u 1000 appuser

# Copy requirements first for better caching
COPY requirements.txt .

# Install Python dependencies
RUN pip install --no-cache-dir -r requirements.txt

# Copy application code
COPY . .

# Create necessary directories
RUN mkdir -p logs /tmp/spark-checkpoints && \
    chown -R appuser:appuser /app logs /tmp/spark-checkpoints

# Switch to non-root user
USER appuser

# Expose ports
EXPOSE 8001 8000

# Set environment variables
ENV PYTHONUNBUFFERED=1
ENV PYTHONPATH=/app

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=40s --retries=3 \
    CMD curl -f http://localhost:8001/api/v1/health/liveness || exit 1

# Run the application
CMD ["python", "main.py"]
