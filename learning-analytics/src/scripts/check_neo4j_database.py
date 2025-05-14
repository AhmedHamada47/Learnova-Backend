#!/usr/bin/env python3
"""
Script to check if Neo4j database exists and create it if it doesn't
Run from the etl-service directory: python src/scripts/check_neo4j_database.py
"""

import sys
import os

# Add parent directory to path for imports
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from neo4j import GraphDatabase
import config
from loguru import logger

logger.remove()
logger.add(sys.stderr, level="INFO")
logger.add("neo4j_check.log", rotation="10 MB", level="DEBUG")

def print_header(text):
    """Print a header with dashes"""
    print("\n" + "=" * 80)
    print(f" {text}")
    print("=" * 80)

def connect_to_neo4j():
    """Connect to Neo4j and return driver"""
    try:
        driver = GraphDatabase.driver(
            config.NEO4J_URI,
            auth=(config.NEO4J_USERNAME, config.NEO4J_PASSWORD)
        )
        logger.info(f"Connected to Neo4j at {config.NEO4J_URI}")
        return driver
    except Exception as e:
        logger.error(f"Failed to connect to Neo4j: {str(e)}")
        return None

def check_database_exists(driver, database_name):
    """Check if database exists"""
    logger.info(f"Checking if database '{database_name}' exists")
    
    try:
        # Connect to system database to check for existence of other databases
        with driver.session(database="system") as session:
            query = """
            SHOW DATABASES
            YIELD name
            WHERE name = $database_name
            RETURN count(*) > 0 AS exists
            """
            
            result = session.run(query, database_name=database_name)
            record = result.single()
            
            if record and record["exists"]:
                logger.info(f"Database '{database_name}' exists")
                return True
            else:
                logger.info(f"Database '{database_name}' does not exist")
                return False
                
    except Exception as e:
        logger.error(f"Error checking database existence: {str(e)}")
        return False

def create_database(driver, database_name):
    """Create database if it doesn't exist"""
    logger.info(f"Creating database '{database_name}'")
    
    try:
        with driver.session(database="system") as session:
            query = f"CREATE DATABASE {database_name} IF NOT EXISTS"
            session.run(query)
            logger.info(f"Created database '{database_name}'")
            return True
    except Exception as e:
        logger.error(f"Error creating database: {str(e)}")
        return False

def setup_database_schema(driver, database_name):
    """Set up database schema"""
    logger.info(f"Setting up schema for database '{database_name}'")
    
    try:
        with driver.session(database=database_name) as session:
            # Create constraints for uniqueness
            constraints = [
                "CREATE CONSTRAINT student_id IF NOT EXISTS FOR (s:Student) REQUIRE s.id IS UNIQUE",
                "CREATE CONSTRAINT course_idea_id IF NOT EXISTS FOR (c:CourseIdea) REQUIRE c.id IS UNIQUE",
                "CREATE CONSTRAINT question_id IF NOT EXISTS FOR (q:Question) REQUIRE q.id IS UNIQUE",
                "CREATE CONSTRAINT weakness_pattern_id IF NOT EXISTS FOR (w:WeaknessPattern) REQUIRE w.id IS UNIQUE",
                "CREATE CONSTRAINT tenant_id IF NOT EXISTS FOR (t:Tenant) REQUIRE t.id IS UNIQUE",
                "CREATE CONSTRAINT raw_data_id IF NOT EXISTS FOR (r:RawData) REQUIRE r.id IS UNIQUE"
            ]
            
            for constraint in constraints:
                try:
                    session.run(constraint)
                    logger.debug(f"Applied constraint: {constraint}")
                except Exception as e:
                    logger.warning(f"Constraint already exists or error: {str(e)}")
            
            logger.info(f"Schema setup completed for database '{database_name}'")
            return True
    except Exception as e:
        logger.error(f"Error setting up schema: {str(e)}")
        return False

def main():
    """Main function"""
    print_header("Neo4j Database Check")
    
    driver = connect_to_neo4j()
    if not driver:
        logger.error("Failed to connect to Neo4j")
        sys.exit(1)
    
    try:
        database_name = config.NEO4J_DATABASE
        logger.info(f"Using database name: {database_name}")
        
        exists = check_database_exists(driver, database_name)
        
        if not exists:
            logger.info(f"Database '{database_name}' does not exist, creating...")
            created = create_database(driver, database_name)
            
            if not created:
                logger.error(f"Failed to create database '{database_name}'")
                sys.exit(1)
        
        # Set up schema regardless of whether the database is new or existing
        setup_database_schema(driver, database_name)
        
        logger.info("Database check and setup completed successfully")
    finally:
        driver.close()

if __name__ == "__main__":
    main()
