#!/usr/bin/env python3
"""
Start Script for ETL Service
Checks Neo4j database and starts both the ETL service and API server
"""

import os
import sys
import time
import multiprocessing
import subprocess
from loguru import logger

# Add parent directory to path to allow imports
sys.path.append(os.path.dirname(os.path.abspath(__file__)))
import config

# Configure logger
logger.remove()
logger.add(sys.stderr, level="INFO")
logger.add("etl_service.log", rotation="100 MB", level="DEBUG")

def run_script(script_path):
    """Run a Python script"""
    try:
        # Get the absolute path of the script
        abs_script_path = os.path.abspath(script_path)
        logger.info(f"Running script: {abs_script_path}")
        
        # Run the script with the correct Python environment
        result = subprocess.run(
            [sys.executable, abs_script_path],
            check=True,
            env=os.environ.copy()
        )
        logger.info(f"Script completed with return code: {result.returncode}")
        return True
    except subprocess.CalledProcessError as e:
        logger.error(f"Error running script {script_path}: {e}")
        return False

def run_etl_service():
    """Run the ETL service"""
    logger.info("Starting ETL service")
    try:
        # Get the main.py path
        main_script_path = os.path.join(os.path.dirname(os.path.abspath(__file__)), "main.py")
        
        # Run as a separate process with full environment
        subprocess.run(
            [sys.executable, main_script_path],
            check=True,
            env=os.environ.copy()
        )
    except Exception as e:
        logger.error(f"Error running ETL service: {e}")

def run_api_service():
    """Run the API service"""
    logger.info("Starting API service")
    try:
        # Run uvicorn directly as a separate process
        app_module = "api_service:app"
        cmd = [
            sys.executable,
            "-m",
            "uvicorn",
            app_module,
            "--host",
            config.FASTAPI_HOST,
            "--port",
            str(config.FASTAPI_PORT)
        ]
        
        # Add reload flag if in debug mode
        if config.FASTAPI_DEBUG:
            cmd.append("--reload")
            
        logger.info(f"Running command: {' '.join(cmd)}")
        
        # Run with the correct working directory and environment
        subprocess.run(
            cmd,
            check=True,
            cwd=os.path.dirname(os.path.abspath(__file__)),
            env=os.environ.copy()
        )
    except Exception as e:
        logger.error(f"Error running API service: {e}")

def check_neo4j():
    """Check if Neo4j database exists and initialize it if needed"""
    logger.info("Checking Neo4j database")
    script_path = os.path.join(os.path.dirname(os.path.abspath(__file__)), "scripts", "check_neo4j_database.py")
    return run_script(script_path)

def main():
    """Main entry point"""
    logger.info("Starting ETL Service initialization")
    
    # Step 1: Check Neo4j database
    if not check_neo4j():
        logger.error("Failed to check/initialize Neo4j database. Exiting.")
        sys.exit(1)
    
    # Step 2: Start the ETL service and API server as separate processes
    etl_process = multiprocessing.Process(target=run_etl_service)
    api_process = multiprocessing.Process(target=run_api_service)
    
    etl_process.start()
    logger.info("ETL service process started")
    
    # Wait a moment before starting API service
    time.sleep(2)
    
    api_process.start()
    logger.info("API service process started")
    
    # Keep main thread alive and monitor processes
    try:
        while True:
            time.sleep(5)
            
            # Check if processes are still alive
            if not etl_process.is_alive():
                logger.error("ETL service process died. Restarting...")
                etl_process.terminate()  # Make sure it's fully terminated
                etl_process = multiprocessing.Process(target=run_etl_service)
                etl_process.start()
            
            if not api_process.is_alive():
                logger.error("API service process died. Restarting...")
                api_process.terminate()  # Make sure it's fully terminated
                api_process = multiprocessing.Process(target=run_api_service)
                api_process.start()
                
    except KeyboardInterrupt:
        logger.info("Received keyboard interrupt. Shutting down.")
        etl_process.terminate()
        api_process.terminate()
        etl_process.join(timeout=5)
        api_process.join(timeout=5)
    
    logger.info("ETL Service shutdown complete")

if __name__ == "__main__":
    # Set spawn method for Windows compatibility
    multiprocessing.set_start_method('spawn', force=True)
    main()
