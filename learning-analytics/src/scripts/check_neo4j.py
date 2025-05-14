#!/usr/bin/env python3
"""
Script to check Neo4j database and its contents
Run from the learning-analytics directory: python src/scripts/check_neo4j.py
"""

import sys
import os

# Add parent directory to path for imports
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from neo4j import GraphDatabase
import config
from tabulate import tabulate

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
        print(f"Connected to Neo4j at {config.NEO4J_URI}")
        return driver
    except Exception as e:
        print(f"Failed to connect to Neo4j: {str(e)}")
        sys.exit(1)

def check_nodes(driver):
    """Check all nodes in the database"""
    print_header("Node Counts")

    with driver.session() as session:
        query = """
        MATCH (n)
        RETURN labels(n) AS type, count(n) AS count
        ORDER BY count DESC
        """

        result = session.run(query)
        records = [{"Type": ", ".join(record["type"]), "Count": record["count"]} for record in result]

        if not records:
            print("No nodes found in the database")
        else:
            print(tabulate(records, headers="keys", tablefmt="grid"))

def check_relationships(driver):
    """Check all relationships in the database"""
    print_header("Relationship Counts")

    with driver.session() as session:
        query = """
        MATCH ()-[r]->()
        RETURN type(r) AS type, count(r) AS count
        ORDER BY count DESC
        """

        result = session.run(query)
        records = [{"Type": record["type"], "Count": record["count"]} for record in result]

        if not records:
            print("No relationships found in the database")
        else:
            print(tabulate(records, headers="keys", tablefmt="grid"))

def check_tenants(driver):
    """Check tenants in the database"""
    print_header("Tenants")

    with driver.session() as session:
        query = """
        MATCH (t:Tenant)
        OPTIONAL MATCH (n)-[:BELONGS_TO]->(t)
        WITH t, count(n) as entity_count
        RETURN t.id AS tenant_id, entity_count
        ORDER BY tenant_id
        """

        result = session.run(query)
        records = [{"Tenant ID": record["tenant_id"], "Entity Count": record["entity_count"]} for record in result]

        if not records:
            print("No tenants found in the database")
        else:
            print(tabulate(records, headers="keys", tablefmt="grid"))

def check_weakness_patterns(driver):
    """Check weakness patterns in the database"""
    print_header("Weakness Patterns")

    with driver.session() as session:
        query = """
        MATCH (w:WeaknessPattern)
        OPTIONAL MATCH (s:Student)-[:HAS_WEAKNESS]->(w)
        WITH w, count(DISTINCT s) as student_count
        OPTIONAL MATCH (w)-[:INVOLVES_CONCEPT]->(c:CourseIdea)
        WITH w, student_count, collect(DISTINCT c.id) as concepts
        RETURN w.id AS pattern_id,
               w.severity AS severity,
               student_count,
               size(concepts) AS concept_count,
               w.description AS description
        ORDER BY w.severity DESC
        LIMIT 10
        """

        result = session.run(query)
        records = []
        for record in result:
            records.append({
                "Pattern ID": record["pattern_id"],
                "Severity": record["severity"],
                "Students": record["student_count"],
                "Concepts": record["concept_count"],
                "Description": record["description"][:50] + "..." if len(record["description"]) > 50 else record["description"]
            })

        if not records:
            print("No weakness patterns found in the database")
        else:
            print(tabulate(records, headers="keys", tablefmt="grid"))

def check_student_performance(driver):
    """Check student performance by course idea"""
    print_header("Student Performance by Course Idea")

    with driver.session() as session:
        query = """
        MATCH (s:Student)-[a:ANSWERED]->(q:Question)-[:BELONGS_TO_CONCEPT]->(c:CourseIdea)
        WITH c,
             count(a) AS total_answers,
             sum(CASE WHEN a.is_correct = true THEN 1 ELSE 0 END) AS correct_answers
        WHERE total_answers > 10
        RETURN c.id AS course_idea_id,
               c.name AS course_idea_name,
               total_answers,
               correct_answers,
               toFloat(correct_answers) / total_answers AS accuracy
        ORDER BY accuracy ASC
        LIMIT 10
        """

        result = session.run(query)
        records = []
        for record in result:
            records.append({
                "Course Idea ID": record["course_idea_id"],
                "Name": record["course_idea_name"],
                "Total Answers": record["total_answers"],
                "Correct": record["correct_answers"],
                "Accuracy": f"{record['accuracy']:.2%}"
            })

        if not records:
            print("No student performance data found in the database")
        else:
            print(tabulate(records, headers="keys", tablefmt="grid"))

def check_schema(driver):
    """Check Neo4j schema (indexes and constraints)"""
    print_header("Neo4j Schema")

    with driver.session() as session:
        query = """
        SHOW CONSTRAINTS
        """

        result = session.run(query)
        records = []
        for record in result:
            records.append({
                "Name": record.get("name", "N/A"),
                "Type": record.get("type", "N/A"),
                "Entity Type": record.get("entityType", "N/A"),
                "Properties": ", ".join(record.get("properties", []))
            })

        if not records:
            print("No constraints found in the database")
        else:
            print("Constraints:")
            print(tabulate(records, headers="keys", tablefmt="grid"))

def main():
    """Main function"""
    driver = connect_to_neo4j()

    try:
        # Run checks
        check_schema(driver)
        check_nodes(driver)
        check_relationships(driver)
        check_tenants(driver)
        check_weakness_patterns(driver)
        check_student_performance(driver)

    except Exception as e:
        print(f"Error running checks: {str(e)}")
    finally:
        driver.close()

if __name__ == "__main__":
    main()
