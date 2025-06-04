#!/usr/bin/env python3
"""
Start Script for ETL Service
Checks Neo4j database and starts both the ETL service and API server
"""

import os
import sys
import time
import subprocess
from loguru import logger

# Add the current directory to Python's path
sys.path.append(os.path.dirname(os.path.abspath(__file__)))
import config

# Configure logger
logger.remove()
logger.add(sys.stderr, level="INFO")
logger.add("etl_service.log", rotation="100 MB", level="DEBUG")

def run_script(script_path):
    """Run a Python script"""
    try:
        subprocess.run([sys.executable, script_path], check=True)
        return True
    except subprocess.CalledProcessError as e:
        logger.error(f"Error running script {script_path}: {e}")
        return False

def run_process(script_path):
    """Run a Python script as a separate process"""
    try:
        process = subprocess.Popen([sys.executable, script_path])
        return process
    except Exception as e:
        logger.error(f"Error running script {script_path} as process: {e}")
        return None

def check_neo4j():
    """Check if Neo4j database exists and initialize it if needed"""
    logger.info("Checking Neo4j database")
    script_path = os.path.join(os.path.dirname(__file__), "scripts", "check_neo4j_database.py")
    return run_script(script_path)

def main():
    """Main entry point"""
    logger.info("Starting ETL Service initialization")

    # Step 1: Check Neo4j database
    if not check_neo4j():
        logger.error("Failed to check/initialize Neo4j database. Exiting.")
        sys.exit(1)

    # Step 2: Start the ETL service and API server as separate processes
    etl_script_path = os.path.join(os.path.dirname(__file__), "main.py")
    api_script_path = os.path.join(os.path.dirname(__file__), "api_service.py")

    logger.info(f"Starting ETL service from {etl_script_path}")
    etl_process = run_process(etl_script_path)

    if not etl_process:
        logger.error("Failed to start ETL service.")
        sys.exit(1)

    # Wait a moment before starting API service
    time.sleep(2)

    logger.info(f"Starting API service from {api_script_path}")
    api_process = run_process(api_script_path)

    if not api_process:
        logger.error("Failed to start API service.")
        etl_process.terminate()
        sys.exit(1)

    logger.info("Both services started successfully")

    # Keep main thread alive and monitor processes
    try:
        while True:
            time.sleep(5)

            # Check if processes are still alive
            if etl_process.poll() is not None:
                logger.error("ETL service process died. Restarting...")
                etl_process = run_process(etl_script_path)
                if not etl_process:
                    logger.error("Failed to restart ETL service.")
                    api_process.terminate()
                    sys.exit(1)

            if api_process.poll() is not None:
                logger.error("API service process died. Restarting...")
                api_process = run_process(api_script_path)
                if not api_process:
                    logger.error("Failed to restart API service.")
                    etl_process.terminate()
                    sys.exit(1)

    except KeyboardInterrupt:
        logger.info("Received keyboard interrupt. Shutting down.")
        # Terminate processes
        etl_process.terminate()
        api_process.terminate()

    logger.info("ETL Service shutdown complete")

if __name__ == "__main__":
    main()
