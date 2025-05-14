#!/usr/bin/env python3
"""
Start Script for ETL Service
Checks Neo4j database and starts both the ETL service and API server
"""

import os
import sys
import time
import threading
import subprocess
from loguru import logger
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

def run_etl_service():
    """Run the ETL service"""
    logger.info("Starting ETL service")
    try:
        # Import and run ETL service
        from main import main
        main()
    except Exception as e:
        logger.error(f"Error running ETL service: {e}")

def run_api_service():
    """Run the API service"""
    logger.info("Starting API service")
    try:
        # Import and run API service
        from api_service import start
        start()
    except Exception as e:
        logger.error(f"Error running API service: {e}")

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
    
    # Step 2: Start the ETL service and API server in separate threads
    etl_thread = threading.Thread(target=run_etl_service, daemon=True)
    api_thread = threading.Thread(target=run_api_service, daemon=True)
    
    etl_thread.start()
    logger.info("ETL service thread started")
    
    # Wait a moment before starting API service
    time.sleep(2)
    
    api_thread.start()
    logger.info("API service thread started")
    
    # Keep main thread alive
    try:
        while True:
            time.sleep(1)
            
            # Check if threads are still alive
            if not etl_thread.is_alive():
                logger.error("ETL service thread died. Restarting...")
                etl_thread = threading.Thread(target=run_etl_service, daemon=True)
                etl_thread.start()
            
            if not api_thread.is_alive():
                logger.error("API service thread died. Restarting...")
                api_thread = threading.Thread(target=run_api_service, daemon=True)
                api_thread.start()
                
    except KeyboardInterrupt:
        logger.info("Received keyboard interrupt. Shutting down.")
    
    logger.info("ETL Service shutdown complete")

if __name__ == "__main__":
    main()
