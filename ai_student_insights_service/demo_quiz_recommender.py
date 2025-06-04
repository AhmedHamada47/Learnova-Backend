"""
Quiz Recommender Demo Script

Demonstrates how to use the quiz recommendation system with sample data.
This script shows the complete workflow from training to generating recommendations.
"""

import pandas as pd
import numpy as np
from datetime import datetime, timedelta
import uuid

# Set up the path for imports
import sys
import os
sys.path.append(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

from models.quiz_recommender import QuizRecommender


def generate_sample_data():
    """Generate sample data for demonstration"""
    
    # Generate sample performance data
    np.random.seed(42)
    
    students = [f"student_{i}" for i in range(1, 21)]  # 20 students
    questions = [f"q_{i}" for i in range(1, 101)]  # 100 questions
    
    performance_data = []
    
    for student in students:
        # Each student answers 30-60 questions randomly
        num_answers = np.random.randint(30, 61)
        student_questions = np.random.choice(questions, size=num_answers, replace=False)
        
        # Student ability affects performance
        student_ability = np.random.uniform(0.3, 0.9)
        
        for question in student_questions:
            # Simulate question difficulty
            question_difficulty = np.random.uniform(0.2, 0.8)
            
            # Probability of correct answer based on ability vs difficulty
            prob_correct = max(0.1, min(0.9, student_ability - question_difficulty + 0.5))
            correct = np.random.random() < prob_correct
            
            # Time taken (influenced by difficulty and correctness)
            base_time = 60 + question_difficulty * 120  # 60-180 seconds
            if correct:
                time_taken = base_time * np.random.uniform(0.8, 1.2)
            else:
                time_taken = base_time * np.random.uniform(1.2, 2.0)  # Takes longer when wrong
            
            performance_data.append({
                'student_id': student,
                'question_id': question,
                'correct': 1 if correct else 0,
                'time_taken': int(time_taken),
                'timestamp': datetime.now() - timedelta(days=np.random.randint(0, 30))
            })
    
    performance_df = pd.DataFrame(performance_data)
    
    # Generate sample question data
    question_data = []
    difficulty_levels = ['easy', 'medium', 'hard']
    question_types = ['multiple_choice', 'true_false', 'short_answer', 'essay']
    course_ideas = [f"concept_{i}" for i in range(1, 21)]  # 20 concepts
    
    for question in questions:
        difficulty = np.random.choice(difficulty_levels)
        concept = np.random.choice(course_ideas)
        
        question_data.append({
            'question_id': question,
            'course_idea_id': concept,
            'difficulty_level': difficulty,
            'question_type': np.random.choice(question_types),
            'tags': [f"tag_{np.random.randint(1, 6)}" for _ in range(np.random.randint(1, 4))],
            'estimated_time': {'easy': 60, 'medium': 120, 'hard': 180}[difficulty]
        })
    
    question_df = pd.DataFrame(question_data)
    
    # Generate sample course structure data
    course_structure_data = []
    
    for i, concept in enumerate(course_ideas):
        # Some concepts have prerequisites
        prerequisites = []
        if i > 0 and np.random.random() < 0.3:  # 30% chance of having prerequisites
            num_prereqs = np.random.randint(1, min(3, i))
            prerequisites = [course_ideas[j] for j in np.random.choice(i, size=num_prereqs, replace=False)]
        
        course_structure_data.append({
            'course_idea_id': concept,
            'course_id': 'algebra101',
            'name': f'Concept {concept}',
            'prerequisite_ids': prerequisites,
            'difficulty_order': i + 1,
            'learning_objectives': [f'Understand {concept}', f'Apply {concept}'],
            'estimated_duration_minutes': np.random.randint(20, 60)
        })
    
    course_structure_df = pd.DataFrame(course_structure_data)
    
    return performance_df, question_df, course_structure_df


def demo_quiz_recommender():
    """Demonstrate the quiz recommender functionality"""
    
    print("=== Quiz Recommender Demo ===\\n")
    
    # Generate sample data
    print("1. Generating sample data...")
    performance_df, question_df, course_structure_df = generate_sample_data()
    
    print(f"   - Generated {len(performance_df)} performance records")
    print(f"   - Generated {len(question_df)} questions")
    print(f"   - Generated {len(course_structure_df)} course concepts\\n")
    
    # Initialize and train the recommender
    print("2. Initializing and training the quiz recommender...")
    recommender = QuizRecommender(num_questions=5, allow_stretch=True, time_limit_minutes=20)
    
    try:
        recommender.fit(performance_df, question_df, course_structure_df)
        print("   - Training completed successfully\\n")
    except Exception as e:
        print(f"   - Training failed: {str(e)}")
        print("   - Continuing with default mode...\\n")
    
    # Generate recommendations for different students
    print("3. Generating quiz recommendations...")
    
    students_to_test = ['student_1', 'student_10', 'student_20']
    
    for student_id in students_to_test:
        print(f"\\n   Recommendation for {student_id}:")
        print("   " + "="*50)
        
        try:
            recommendation = recommender.recommend_quiz(
                student_id=student_id,
                course_id='algebra101',
                tenant_id='1'
            )
            
            print(f"   Recommendation ID: {recommendation['recommendation_id']}")
            print(f"   Number of questions: {len(recommendation['questions'])}")
            print(f"   Estimated time: {recommendation['estimated_completion_time_minutes']} minutes")
            print(f"   Focus areas: {recommendation['focus_areas']}")
            print(f"   Reasoning: {recommendation['recommendation_reasoning']}")
            
            # Show question details
            print("\\n   Selected questions:")
            for i, question in enumerate(recommendation['questions'], 1):
                print(f"     {i}. {question['question_id']} (Difficulty: {question['difficulty']:.2f}, "
                      f"Purpose: {question['purpose']}, Time: {question['estimated_time_seconds']}s)")
            
        except Exception as e:
            print(f"   Error generating recommendation: {str(e)}")
    
    # Demonstrate explanation functionality
    print("\\n\\n4. Generating detailed explanation...")
    
    try:
        # Get the last recommendation ID
        if 'recommendation' in locals() and 'recommendation_id' in recommendation:
            explanation = recommender.explain_recommendation(recommendation['recommendation_id'])
            
            print(f"\\n   Explanation for {recommendation['recommendation_id']}:")
            print("   " + "="*60)
            
            for section_name, section_content in explanation['explanation_sections'].items():
                print(f"\\n   {section_name.replace('_', ' ').title()}:")
                if isinstance(section_content, list):
                    for item in section_content:
                        print(f"     - {item}")
                else:
                    print(f"     {section_content}")
        
    except Exception as e:
        print(f"   Error generating explanation: {str(e)}")
    
    print("\\n\\n=== Demo Complete ===")
    print("\\nThe quiz recommender system includes:")
    print("- Student profiling based on performance history")
    print("- Intelligent question selection with multiple strategies")
    print("- Personalized difficulty estimation")
    print("- Detailed explanations for transparency")
    print("- Multi-tenant support")
    print("- Model persistence and incremental learning")


if __name__ == "__main__":
    demo_quiz_recommender()
