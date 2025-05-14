#!/usr/bin/env python3
"""
Test script for the ETL pipeline
This script:
1. Clears the Neo4j database
2. Generates mock data
3. Simulates CDC events
4. Processes the data through the ETL pipeline
5. Verifies the results in Neo4j

Usage:
  python src/scripts/test_etl_pipeline.py

Options:
  --tenant-id=<id>  Test tenant ID [default: test1]
  --clear-db        Clear the Neo4j database before testing [default: True]
  --help            Show this help message
"""

import sys
import os
import json
import time
import random
import uuid
from datetime import datetime, timedelta
from docopt import docopt

# Add parent directory to path for imports
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from neo4j import GraphDatabase
import config
from spark_processor import SparkProcessor
from neo4j_writer import Neo4jWriter

# Test configuration
NUM_COURSE_IDEAS = 5
NUM_QUESTIONS_PER_IDEA = 10
NUM_STUDENTS = 20
NUM_ANSWERS_PER_STUDENT = 100  # Each student answers multiple questions

class ETLPipelineTester:
    """Test harness for the ETL pipeline"""

    def __init__(self, tenant_id="test1", clear_db=True):
        self.tenant_id = tenant_id
        self.clear_db = clear_db
        self.neo4j_writer = None
        self.spark_processor = None
        self.course_ideas = []
        self.questions = []
        self.students = []
        self.test_entities = {}

    def initialize(self):
        """Initialize test components"""
        print(f"Initializing test for tenant {self.tenant_id}...")
        
        # Initialize Neo4j writer
        self.neo4j_writer = Neo4jWriter()
        
        # Initialize Spark processor
        self.spark_processor = SparkProcessor()
        
        # Clear database if requested
        if self.clear_db:
            self._clear_database()
            
        print("Initialization complete")
        return True

    def _clear_database(self):
        """Clear the Neo4j database for the test tenant"""
        print(f"Clearing Neo4j database for tenant {self.tenant_id}...")
        
        with self.neo4j_writer.driver.session() as session:
            # Delete all nodes and relationships for this tenant
            query = """
            MATCH (n {tenant_id: $tenant_id})
            DETACH DELETE n
            """
            session.run(query, tenant_id=self.tenant_id)
            
            # Also delete any weakness patterns associated with this tenant
            query = """
            MATCH (w:WeaknessPattern {tenant_id: $tenant_id})
            DETACH DELETE w
            """
            session.run(query, tenant_id=self.tenant_id)
            
            print("Database cleared")

    def generate_mock_data(self):
        """Generate mock data for testing"""
        print("Generating mock data...")
        
        # Generate course ideas
        self._generate_course_ideas()
        
        # Generate questions for each course idea
        self._generate_questions()
        
        # Generate students
        self._generate_students()
        
        print(f"Generated {len(self.course_ideas)} course ideas, {len(self.questions)} questions, and {len(self.students)} students")

    def _generate_course_ideas(self):
        """Generate mock course ideas"""
        subjects = ["Math", "Science", "Programming", "Language", "History"]
        topics = ["Basics", "Intermediate", "Advanced", "Applied", "Theory"]
        
        for i in range(NUM_COURSE_IDEAS):
            course_idea = {
                "id": i + 1,
                "name": f"{random.choice(subjects)} {random.choice(topics)} {i+1}",
                "course_id": 1,
                "order": i + 1,
                "created_at": datetime.now().isoformat(),
                "updated_at": datetime.now().isoformat()
            }
            self.course_ideas.append(course_idea)

    def _generate_questions(self):
        """Generate mock questions for each course idea"""
        question_id = 1
        
        for course_idea in self.course_ideas:
            for j in range(NUM_QUESTIONS_PER_IDEA):
                hardness = random.randint(1, 3)
                question = {
                    "id": question_id,
                    "name": f"Question {question_id}",
                    "text": f"This is the text for question {question_id} in course idea {course_idea['id']}",
                    "hardness": str(hardness),  # As string to match database format
                    "type": "MultipleChoice",
                    "course_idea_id": course_idea["id"],
                    "user_id": 1,  # Teacher ID
                    "created_at": datetime.now().isoformat(),
                    "updated_at": datetime.now().isoformat()
                }
                self.questions.append(question)
                question_id += 1

    def _generate_students(self):
        """Generate mock students"""
        for i in range(NUM_STUDENTS):
            student = {
                "id": i + 1,
                "name": f"Student {i+1}",
                "email": f"student{i+1}@example.com",
                "created_at": datetime.now().isoformat(),
                "updated_at": datetime.now().isoformat()
            }
            self.students.append(student)

    def simulate_cdc_events(self):
        """Simulate CDC events and process them"""
        print("Simulating CDC events...")
        
        # Process course idea events
        for course_idea in self.course_ideas:
            self._process_course_idea_event(course_idea)
        
        # Process question events
        for question in self.questions:
            self._process_question_event(question)
        
        # Process student events
        for student in self.students:
            self._process_student_event(student)
        
        # Generate and process student answers
        answers = self._generate_student_answers()
        for answer in answers:
            self._process_student_answer_event(answer)
        
        print(f"Processed {len(self.course_ideas) + len(self.questions) + len(self.students) + len(answers)} events")

    def _process_course_idea_event(self, course_idea):
        """Process a course idea CDC event"""
        event = {
            "tenant_id": self.tenant_id,
            "_table": "course_ideas",
            "id": course_idea["id"],
            "name": course_idea["name"],
            "course_id": course_idea["course_id"],
            "order": course_idea["order"],
            "created_at": course_idea["created_at"],
            "updated_at": course_idea["updated_at"]
        }
        self.spark_processor.process_message(event)

    def _process_question_event(self, question):
        """Process a question CDC event"""
        event = {
            "tenant_id": self.tenant_id,
            "_table": "questions",
            "id": question["id"],
            "name": question["name"],
            "text": question["text"],
            "hardness": question["hardness"],
            "type": question["type"],
            "course_idea_id": question["course_idea_id"],
            "user_id": question["user_id"],
            "created_at": question["created_at"],
            "updated_at": question["updated_at"]
        }
        self.spark_processor.process_message(event)

    def _process_student_event(self, student):
        """Process a student user CDC event"""
        # In real system, this would come from the users table
        event = {
            "tenant_id": self.tenant_id,
            "_table": "users",
            "id": student["id"],
            "name": student["name"],
            "email": student["email"],
            "type": "STUDENT",
            "created_at": student["created_at"],
            "updated_at": student["updated_at"]
        }
        # For students, we need to handle them specially
        self.neo4j_writer.upsert_student(self.tenant_id, student["id"], {"name": student["name"]})

    def _generate_student_answers(self):
        """Generate mock student answers"""
        answers = []
        answer_id = 1
        
        # Create a skewed distribution of questions to simulate real-world scenarios
        # Some questions will be answered more frequently than others
        weighted_questions = []
        for q in self.questions:
            # Questions with lower hardness are answered more frequently
            weight = 4 - int(q["hardness"])  # Hardness 1 = weight 3, Hardness 3 = weight 1
            weighted_questions.extend([q] * weight)
        
        # Create patterns of weakness for groups of students
        # Students 1-7: Weak in course_idea 1
        # Students 8-14: Weak in course_idea 3
        # Students 15-20: Weak in course_idea 5 (if it exists)
        student_weaknesses = {}
        for student in self.students:
            sid = student["id"]
            if sid <= 7:
                student_weaknesses[sid] = 1  # Weak in course idea 1
            elif sid <= 14:
                student_weaknesses[sid] = 3  # Weak in course idea 3
            else:
                student_weaknesses[sid] = 5 if len(self.course_ideas) >= 5 else 1  # Weak in course idea 5 if it exists
        
        # Generate answers
        for student in self.students:
            for _ in range(NUM_ANSWERS_PER_STUDENT):
                # Choose a random question
                question = random.choice(weighted_questions)
                
                # Determine if the answer is correct - depends on student's weakness
                # If this question belongs to the student's weak course_idea, they're more likely to get it wrong
                is_correct = True
                if question["course_idea_id"] == student_weaknesses[student["id"]]:
                    # 30% chance to get it right in their weak area
                    is_correct = random.random() > 0.7
                else:
                    # 80% chance to get it right in their strong areas
                    is_correct = random.random() < 0.8
                
                # Generate random time taken - longer for wrong answers and for harder questions
                base_time = 10  # seconds
                hardness_factor = int(question["hardness"]) * 5  # Harder questions take longer
                correctness_factor = 0 if is_correct else 10  # Wrong answers usually take longer
                variation = random.randint(-5, 5)  # Random variation
                time_taken = max(1, base_time + hardness_factor + correctness_factor + variation)
                
                # Create the answer
                answer = {
                    "id": answer_id,
                    "user_id": student["id"],
                    "question_id": question["id"],
                    "online_passed_exam_id": 1,  # Mock exam ID
                    "is_correct": is_correct,
                    "time_taken_to_answer": time_taken,
                    "student_awarded_mark": 1.0 if is_correct else 0.0,
                    "max_question_mark": 1.0,
                    "created_at": datetime.now().isoformat()
                }
                answers.append(answer)
                answer_id += 1
        
        return answers

    def _process_student_answer_event(self, answer):
        """Process a student answer CDC event"""
        event = {
            "tenant_id": self.tenant_id,
            "_table": "online_exam_student_answers",
            "id": answer["id"],
            "user_id": answer["user_id"],
            "question_id": answer["question_id"],
            "online_passed_exam_id": answer["online_passed_exam_id"],
            "is_correct": answer["is_correct"],
            "time_taken_to_answer": answer["time_taken_to_answer"],
            "student_awarded_mark": answer["student_awarded_mark"],
            "max_question_mark": answer["max_question_mark"],
            "created_at": answer["created_at"]
        }
        self.spark_processor.process_message(event)

    def trigger_model_update(self):
        """Trigger the model to update and identify weaknesses"""
        print("Triggering model update...")
        
        # Force update of features and model
        self.spark_processor.update_features()
        self.spark_processor.identify_weaknesses()
        
        print("Model update complete")

    def verify_results(self):
        """Verify the results in Neo4j"""
        print("\nVerifying results...")
        success = True
        
        # Connect to Neo4j
        with self.neo4j_writer.driver.session() as session:
            # Verify course ideas
            query = """
            MATCH (c:CourseIdea {tenant_id: $tenant_id})
            RETURN count(c) AS count
            """
            result = session.run(query, tenant_id=self.tenant_id)
            count = result.single()["count"]
            print(f"Course ideas: {count}/{len(self.course_ideas)}")
            if count != len(self.course_ideas):
                success = False
            
            # Verify questions
            query = """
            MATCH (q:Question {tenant_id: $tenant_id})
            RETURN count(q) AS count
            """
            result = session.run(query, tenant_id=self.tenant_id)
            count = result.single()["count"]
            print(f"Questions: {count}/{len(self.questions)}")
            if count != len(self.questions):
                success = False
            
            # Verify students
            query = """
            MATCH (s:Student {tenant_id: $tenant_id})
            RETURN count(s) AS count
            """
            result = session.run(query, tenant_id=self.tenant_id)
            count = result.single()["count"]
            print(f"Students: {count}/{len(self.students)}")
            if count != len(self.students):
                success = False
            
            # Verify question-course idea relationships
            query = """
            MATCH (q:Question {tenant_id: $tenant_id})-[:BELONGS_TO_CONCEPT]->(c:CourseIdea {tenant_id: $tenant_id})
            RETURN count(q) AS count
            """
            result = session.run(query, tenant_id=self.tenant_id)
            count = result.single()["count"]
            print(f"Question-CourseIdea relationships: {count}/{len(self.questions)}")
            if count != len(self.questions):
                success = False
            
            # Verify student answers
            query = """
            MATCH (s:Student {tenant_id: $tenant_id})-[a:ANSWERED]->(q:Question {tenant_id: $tenant_id})
            RETURN count(a) AS count
            """
            result = session.run(query, tenant_id=self.tenant_id)
            count = result.single()["count"]
            expected_count = NUM_STUDENTS * NUM_ANSWERS_PER_STUDENT
            print(f"Student answers: {count}/{expected_count}")
            if count != expected_count:
                success = False
            
            # Verify weakness patterns were created
            query = """
            MATCH (w:WeaknessPattern {tenant_id: $tenant_id})
            RETURN count(w) AS count
            """
            result = session.run(query, tenant_id=self.tenant_id)
            count = result.single()["count"]
            print(f"Weakness patterns: {count}")
            if count == 0:
                success = False
                print("ERROR: No weakness patterns were identified")
            else:
                # Verify pattern details
                query = """
                MATCH (w:WeaknessPattern {tenant_id: $tenant_id})
                OPTIONAL MATCH (s:Student)-[:HAS_WEAKNESS]->(w)
                WITH w, count(DISTINCT s) as student_count
                OPTIONAL MATCH (w)-[:INVOLVES_CONCEPT]->(c:CourseIdea)
                WITH w, student_count, collect(DISTINCT c.id) as concepts
                RETURN w.id AS pattern_id, 
                       w.severity AS severity, 
                       student_count,
                       size(concepts) AS concept_count,
                       w.description AS description,
                       w.recommendations AS recommendations
                ORDER BY w.severity DESC
                """
                result = session.run(query, tenant_id=self.tenant_id)
                records = [dict(record) for record in result]
                
                print("\nWeakness Patterns Identified:")
                for idx, record in enumerate(records):
                    print(f"\nPattern {idx+1}:")
                    print(f"  ID: {record['pattern_id']}")
                    print(f"  Severity: {record['severity']}")
                    print(f"  Students affected: {record['student_count']}")
                    print(f"  Concepts involved: {record['concept_count']}")
                    print(f"  Description: {record['description']}")
                    print(f"  Recommendations:")
                    for rec in record['recommendations']:
                        print(f"    - {rec}")
        
        if success:
            print("\nVERIFICATION SUCCESSFUL: All data was processed correctly")
            return True
        else:
            print("\nVERIFICATION FAILED: Some data was not processed correctly")
            return False

    def test_pipeline(self):
        """Run a complete test of the ETL pipeline"""
        try:
            # Initialize
            if not self.initialize():
                print("Initialization failed, aborting test")
                return False
            
            # Generate mock data
            self.generate_mock_data()
            
            # Simulate CDC events
            self.simulate_cdc_events()
            
            # Wait a moment for processing
            print("Waiting for processing to complete...")
            time.sleep(2)
            
            # Trigger model update
            self.trigger_model_update()
            
            # Verify results
            return self.verify_results()
            
        except Exception as e:
            print(f"Test failed with error: {str(e)}")
            import traceback
            traceback.print_exc()
            return False
        finally:
            # Cleanup
            if self.spark_processor and hasattr(self.spark_processor, 'spark') and self.spark_processor.spark:
                self.spark_processor.spark.stop()
            if self.neo4j_writer:
                self.neo4j_writer.close()

def main():
    """Main function"""
    # Parse command line arguments
    args = docopt(__doc__)
    
    tenant_id = args.get('--tenant-id', 'test1')
    clear_db = args.get('--clear-db', True)
    
    # Create and run tester
    tester = ETLPipelineTester(tenant_id=tenant_id, clear_db=clear_db)
    success = tester.test_pipeline()
    
    # Exit with appropriate code
    sys.exit(0 if success else 1)

if __name__ == "__main__":
    main()
