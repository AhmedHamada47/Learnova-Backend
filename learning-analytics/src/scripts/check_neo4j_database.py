#!/usr/bin/env python3
"""
Script to check if Neo4j database is initialized with required schema
"""

import os
import sys
import time
from loguru import logger
import neo4j

# Add parent directory to path to allow imports
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
import config

# Configure logger
logger.remove()
logger.add(sys.stderr, level="INFO")

def check_neo4j_connection():
    """Check if Neo4j is available and we can connect to it"""
    try:
        # Create a driver
        driver = neo4j.GraphDatabase.driver(
            config.NEO4J_URI,
            auth=(config.NEO4J_USERNAME, config.NEO4J_PASSWORD)
        )

        # Verify connection
        with driver.session() as session:
            result = session.run("RETURN 1 AS test")
            record = result.single()
            if record and record["test"] == 1:
                logger.info("Successfully connected to Neo4j")
                return driver
            else:
                logger.error("Neo4j connection test failed")
                return None
    except Exception as e:
        logger.error(f"Failed to connect to Neo4j: {str(e)}")
        return None

def initialize_schema(driver):
    """Initialize Neo4j schema with required constraints and indices"""
    try:
        with driver.session() as session:
            # Check if constraints already exist
            result = session.run("SHOW CONSTRAINTS")
            constraints = [record["name"] for record in result]
            
            if "student_tenant_id_constraint" not in constraints:
                logger.info("Creating constraints and indices...")
                
                # Create constraints
                session.run("""
                CREATE CONSTRAINT student_tenant_id_constraint 
                IF NOT EXISTS 
                FOR (s:Student) 
                REQUIRE (s.tenant_id, s.id) IS UNIQUE
                """)
                
                session.run("""
                CREATE CONSTRAINT course_idea_tenant_id_constraint 
                IF NOT EXISTS 
                FOR (c:CourseIdea) 
                REQUIRE (c.tenant_id, c.id) IS UNIQUE
                """)
                
                session.run("""
                CREATE CONSTRAINT question_tenant_id_constraint 
                IF NOT EXISTS 
                FOR (q:Question) 
                REQUIRE (q.tenant_id, q.id) IS UNIQUE
                """)
                
                session.run("""
                CREATE CONSTRAINT weakness_pattern_id_constraint 
                IF NOT EXISTS 
                FOR (w:WeaknessPattern) 
                REQUIRE w.id IS UNIQUE
                """)
                
                # Create indices
                session.run("""
                CREATE INDEX student_tenant_idx
                IF NOT EXISTS
                FOR (s:Student)
                ON (s.tenant_id)
                """)
                
                session.run("""
                CREATE INDEX course_idea_tenant_idx
                IF NOT EXISTS
                FOR (c:CourseIdea)
                ON (c.tenant_id)
                """)
                
                session.run("""
                CREATE INDEX question_tenant_idx
                IF NOT EXISTS
                FOR (q:Question)
                ON (q.tenant_id)
                """)
                
                session.run("""
                CREATE INDEX weakness_pattern_tenant_idx
                IF NOT EXISTS
                FOR (w:WeaknessPattern)
                ON (w.tenant_id)
                """)
                
                logger.info("Schema initialization complete")
            else:
                logger.info("Neo4j schema already initialized")
                
            return True
    except Exception as e:
        logger.error(f"Failed to initialize Neo4j schema: {str(e)}")
        return False

def main():
    """Check and initialize Neo4j database"""
    # Try to connect multiple times with a delay
    retry_count = 0
    max_retries = 5
    retry_delay = 5  # seconds
    
    while retry_count < max_retries:
        driver = check_neo4j_connection()
        if driver:
            # Initialize schema
            if initialize_schema(driver):
                driver.close()
                logger.info("Neo4j database check completed successfully")
                return 0
            else:
                driver.close()
                logger.error("Neo4j schema initialization failed")
                return 1
        
        retry_count += 1
        if retry_count < max_retries:
            logger.info(f"Retrying in {retry_delay} seconds (attempt {retry_count}/{max_retries})")
            time.sleep(retry_delay)
            # Increase retry delay for next attempt
            retry_delay *= 1.5
    
    logger.error("Failed to connect to Neo4j after multiple attempts")
    return 1

if __name__ == "__main__":
    sys.exit(main())
