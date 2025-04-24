import uuid
from datetime import datetime
import random
import pandas as pd
from typing import List, Dict, Any
from loguru import logger

class RecommendationBuilder:
    """Builds quiz recommendation objects based on selected questions"""
    
    def create_recommendation(self,
                             student_id: str,
                             tenant_id: str,
                             selected_questions: List[Dict[str, Any]],
                             weak_concepts: List[str],
                             related_concepts: List[Dict[str, Any]],
                             weakness_pattern: Dict[str, Any],
                             target_duration_minutes: int) -> Dict[str, Any]:
        """
        Create a personalized quiz recommendation object
        
        Args:
            student_id: ID of the student
            tenant_id: ID of the tenant
            selected_questions: List of selected questions
            weak_concepts: List of weak concept IDs
            related_concepts: List of related concepts
            weakness_pattern: The weakness pattern used for recommendation
            target_duration_minutes: Target duration of the quiz in minutes
            
        Returns:
            Quiz recommendation object
        """
        # Generate a request ID
        request_id = f"qr-{datetime.now().strftime('%Y-%m-%d')}-{str(uuid.uuid4())[:8]}"
        
        # Calculate estimated duration based on selected questions
        estimated_duration = sum(q.get('time_estimate_seconds', 120) for q in selected_questions) / 60
        
        # Get concept names from weakness pattern
        concept_names = {}
        for feature in weakness_pattern.get('weak_features', []):
            concept_id = feature.get('course_idea_id')
            concept_name = feature.get('course_idea_name')
            if concept_id and concept_name:
                concept_names[concept_id] = concept_name
        
        # Create topic string for title
        topics = []
        for concept_id in weak_concepts[:2]:  # Limit to first two concepts
            if concept_id in concept_names:
                topics.append(concept_names[concept_id])
            else:
                topics.append(concept_id)
                
        topic_string = " & ".join(topics)
        
        # Create target concepts with mastery levels
        target_concepts = []
        for concept_id in weak_concepts:
            mastery_level = 0.5  # Default value
            
            # Try to get mastery level from weakness pattern
            for feature in weakness_pattern.get('weak_features', []):
                if feature.get('course_idea_id') == concept_id and 'weakness_score' in feature:
                    # Convert weakness score (negative values) to mastery level (0-1)
                    mastery_level = max(0, 1 + feature['weakness_score'])
                    break
            
            target_concepts.append({
                'id': concept_id,
                'name': concept_names.get(concept_id, concept_id),
                'mastery_level': round(mastery_level, 2),
                'target_improvement': round(min(0.2, 1 - mastery_level), 2)
            })
        
        # Format related concepts
        formatted_related_concepts = []
        for concept_data in related_concepts:
            concept_id = concept_data['id']
            
            formatted_related_concepts.append({
                'id': concept_id,
                'name': concept_names.get(concept_id, concept_id),
                'relation_strength': round(concept_data['relation_strength'], 2),
                'mastery_level': 0.5  # Default value
            })
        
        # Create adaptive logic
        adaptive_logic = {
            'sequencing_strategy': 'progressive_difficulty',
            'confidence_building_first': True,
            'stretch_question_included': any(q.get('selection_reason', {}).get('primary') == 'STRETCH_CHALLENGE' for q in selected_questions),
            'remediation_triggers': {},
            'follow_up_recommendation': {
                'based_on_performance': True,
                'min_success_rate_for_advancement': 0.6
            }
        }
        
        # Add remediation triggers based on question difficulties
        for question in selected_questions:
            question_id = question['question_id']
            order = question['order']
            concept_id = question['concept_id']
            difficulty = question['difficulty_for_student']
            
            if difficulty == 'challenging':
                adaptive_logic['remediation_triggers'][f'if_question_{order}_incorrect'] = f"Review concept: {concept_names.get(concept_id, concept_id)}"
        
        # Create analytics from weakness pattern
        analytics = {
            'weakness_pattern_id': weakness_pattern.get('pattern_id', ''),
            'pattern_match_confidence': 0.8,
            'predicted_improvement': 0.15,
            'similar_students_count': weakness_pattern.get('student_count', 0),
            'similar_students_avg_improvement': 0.18,
            'recommended_study_time': target_duration_minutes + 20,
            'instructor_note': weakness_pattern.get('description', '')
        }
        
        # Create the full recommendation object
        recommendation = {
            'request_id': request_id,
            'student_id': student_id,
            'tenant_id': tenant_id,
            'timestamp': datetime.now().isoformat(),
            'quiz_recommendation': {
                'title': f"Personalized Quiz: {topic_string}",
                'description': f"Targeted practice on {topic_string} with progressive difficulty",
                'estimated_duration_minutes': round(estimated_duration),
                'difficulty_level': 'Adaptive',
                'target_concepts': target_concepts,
                'related_concepts': formatted_related_concepts
            },
            'recommended_questions': selected_questions,
            'adaptive_logic': adaptive_logic,
            'analytics': analytics
        }
        
        return recommendation
    
    def create_generic_recommendation(self,
                                     student_id: str,
                                     tenant_id: str,
                                     available_questions: pd.DataFrame,
                                     question_selector,
                                     question_count: int,
                                     target_duration_minutes: int) -> Dict[str, Any]:
        """
        Create a generic quiz recommendation when no weakness patterns are available
        
        Args:
            student_id: ID of the student
            tenant_id: ID of the tenant
            available_questions: DataFrame of available questions
            question_selector: Question selector instance for difficulty prediction
            question_count: Number of questions to select
            target_duration_minutes: Target duration of the quiz in minutes
            
        Returns:
            Quiz recommendation object
        """
        # Generate a request ID
        request_id = f"qr-{datetime.now().strftime('%Y-%m-%d')}-{str(uuid.uuid4())[:8]}"
        
        # Get unique concepts from available questions
        concepts = available_questions['concept_id'].unique()
        
        # Select a subset of concepts to focus on
        focus_concepts = list(concepts)
        random.shuffle(focus_concepts)
        focus_concepts = focus_concepts[:min(3, len(focus_concepts))]
        
        # Create selected questions
        selected_questions = []
        
        # Try to get question_count questions
        if len(available_questions) >= question_count:
            questions = available_questions.sample(question_count)
        else:
            questions = available_questions
            
        # Create selected questions list
        for i, (_, question) in enumerate(questions.iterrows()):
            concept_id = question['concept_id']
            question_id = question['question_id']
            
            # Set difficulty based on position or random assignment
            if i == 0:
                difficulty = 'easy'
            elif i == len(questions) - 1:
                difficulty = 'challenging'
            else:
                difficulty = random.choice(['easy', 'medium', 'medium', 'challenging'])
                
            # Determine selection reason based on whether this is a focus concept
            if concept_id in focus_concepts:
                selection_reason = {
                    'primary': 'CONCEPT_FOCUS',
                    'description': f'Selected to focus on concept {concept_id}',
                    'predicted_success_rate': 0.7
                }
            else:
                selection_reason = {
                    'primary': 'GENERAL_PRACTICE',
                    'description': 'General curriculum practice',
                    'predicted_success_rate': 0.7
                }
                
            # Add to selected questions
            selected_questions.append({
                'question_id': question_id,
                'order': i + 1,
                'concept_id': concept_id,
                'selection_reason': selection_reason,
                'difficulty_for_student': difficulty,
                'time_estimate_seconds': 120 if difficulty == 'medium' else (180 if difficulty == 'challenging' else 90)
            })
                
        # Calculate estimated duration
        estimated_duration = sum(q.get('time_estimate_seconds', 120) for q in selected_questions) / 60
        
        # Create the recommendation object
        recommendation = {
            'request_id': request_id,
            'student_id': student_id,
            'tenant_id': tenant_id,
            'timestamp': datetime.now().isoformat(),
            'quiz_recommendation': {
                'title': "General Practice Quiz",
                'description': "General practice across various concepts",
                'estimated_duration_minutes': round(estimated_duration),
                'difficulty_level': 'Mixed',
                'target_concepts': [{'id': concept, 'name': concept} for concept in focus_concepts],
                'related_concepts': []
            },
            'recommended_questions': selected_questions,
            'adaptive_logic': {
                'sequencing_strategy': 'mixed',
                'confidence_building_first': True,
                'stretch_question_included': True,
                'remediation_triggers': {},
                'follow_up_recommendation': {
                    'based_on_performance': True,
                    'min_success_rate_for_advancement': 0.6
                }
            },
            'analytics': {
                'pattern_match_confidence': 0.0,
                'predicted_improvement': 0.1,
                'similar_students_count': 0,
                'similar_students_avg_improvement': 0.0,
                'recommended_study_time': target_duration_minutes,
                'instructor_note': "This is a general practice quiz as no specific weakness patterns were identified."
            }
        }
        
        return recommendation
