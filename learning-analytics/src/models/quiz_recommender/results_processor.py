import uuid
from datetime import datetime
from typing import List, Dict, Any
from loguru import logger

class ResultsProcessor:
    """Processes quiz results and generates follow-up recommendations"""
    
    def process_results(self, 
                       quiz_id: str,
                       student_id: str,
                       tenant_id: str,
                       question_results: List[Dict[str, Any]]) -> Dict[str, Any]:
        """
        Process quiz results and generate follow-up recommendations
        
        Args:
            quiz_id: ID of the quiz
            student_id: ID of the student
            tenant_id: ID of the tenant
            question_results: List of question results
            
        Returns:
            Follow-up recommendation object
        """
        # Calculate overall score
        correct_count = sum(1 for result in question_results if result.get('is_correct', False))
        score = round(100 * correct_count / len(question_results)) if question_results else 0
        
        # Group results by concept
        concept_performance = self._analyze_concept_performance(question_results)
        
        # Calculate time analysis
        time_analysis = self._analyze_time(question_results, concept_performance)
        
        # Generate follow-up recommendations
        follow_up = self._generate_follow_up_recommendations(concept_performance, score)
        
        # Create the full response object
        response = {
            'request_id': f"fr-{datetime.now().strftime('%Y-%m-%d')}-{str(uuid.uuid4())[:8]}",
            'student_id': student_id,
            'tenant_id': tenant_id,
            'timestamp': datetime.now().isoformat(),
            'performance_summary': {
                'quiz_score': score / 100,  # Decimal form
                'concept_performance': [
                    {
                        'concept_id': concept_id,
                        'success_rate': perf['success_rate'],
                        'mastery_change': perf['mastery_change']
                    }
                    for concept_id, perf in concept_performance.items()
                ],
                'time_analysis': time_analysis
            },
            'follow_up_recommendations': follow_up
        }
        
        return response
        
    def _analyze_concept_performance(self, question_results: List[Dict[str, Any]]) -> Dict[str, Dict[str, Any]]:
        """
        Analyze performance by concept
        
        Args:
            question_results: List of question results
            
        Returns:
            Dictionary of concept performance metrics
        """
        concept_performance = {}
        
        for result in question_results:
            concept_id = result.get('concept_id', '')
            is_correct = result.get('is_correct', False)
            
            if concept_id not in concept_performance:
                concept_performance[concept_id] = {
                    'correct': 0,
                    'total': 0,
                    'success_rate': 0,
                    'mastery_change': 0,
                    'time_taken': 0
                }
                
            concept_performance[concept_id]['correct'] += 1 if is_correct else 0
            concept_performance[concept_id]['total'] += 1
            concept_performance[concept_id]['time_taken'] += result.get('time_taken_seconds', 0)
        
        # Calculate success rates and mastery changes
        for concept_id, perf in concept_performance.items():
            perf['success_rate'] = round(perf['correct'] / perf['total'], 2) if perf['total'] > 0 else 0
            
            # Simple mastery change model: increase for correct answers, decrease for incorrect
            mastery_delta = perf['success_rate'] - 0.5  # Success above 50% increases mastery
            perf['mastery_change'] = round(mastery_delta * 0.1, 2)  # Scale the change
            
        return concept_performance
        
    def _analyze_time(self, 
                     question_results: List[Dict[str, Any]], 
                     concept_performance: Dict[str, Dict[str, Any]]) -> Dict[str, Any]:
        """
        Analyze time spent on questions
        
        Args:
            question_results: List of question results
            concept_performance: Dictionary of concept performance metrics
            
        Returns:
            Time analysis dictionary
        """
        # Calculate time metrics
        time_analysis = {
            'total_time': sum(result.get('time_taken_seconds', 0) for result in question_results),
            'average_per_question': round(sum(result.get('time_taken_seconds', 0) for result in question_results) / len(question_results)) if question_results else 0
        }
        
        # Find slowest concept
        if concept_performance:
            slowest_concept = max(
                concept_performance.keys(),
                key=lambda c: concept_performance[c]['time_taken'] / concept_performance[c]['total'] if concept_performance[c]['total'] > 0 else 0
            )
            time_analysis['slowest_concept'] = slowest_concept
            
        return time_analysis
        
    def _generate_follow_up_recommendations(self, 
                                           concept_performance: Dict[str, Dict[str, Any]],
                                           score: int) -> Dict[str, Any]:
        """
        Generate follow-up recommendations based on performance
        
        Args:
            concept_performance: Dictionary of concept performance metrics
            score: Overall quiz score (0-100)
            
        Returns:
            Follow-up recommendations dictionary
        """
        # Identify concepts needing more practice
        weak_concepts = [
            concept_id for concept_id, perf in concept_performance.items()
            if perf['success_rate'] < 0.6
        ]
        
        # Generate follow-up recommendations
        follow_up = {
            'immediate_actions': []
        }
        
        # Add recommendations based on weak concepts
        for concept_id in weak_concepts:
            follow_up['immediate_actions'].append({
                'type': 'practice',
                'focus_concept': concept_id,
                'question_count': 5,
                'estimated_duration_minutes': 15,
                'priority': 'high'
            })
            
            # Add a learning resource for the first weak concept
            if len(follow_up['immediate_actions']) == 1:
                follow_up['immediate_actions'].append({
                    'type': 'learning_resource',
                    'resource_id': f"resource-{concept_id}",
                    'title': f"Understanding {concept_id}",
                    'estimated_duration_minutes': 10,
                    'priority': 'high'
                })
        
        # Determine next quiz focus
        if weak_concepts:
            follow_up['next_quiz_focus'] = weak_concepts[0]
        else:
            # If performance is good, suggest advancing to related concepts
            follow_up['next_quiz_focus'] = 'advanced_topics'
        
        # Set instructor alert for very low scores
        follow_up['instructor_alert'] = score < 40
        
        if score < 40:
            follow_up['instructor_message'] = "Student is struggling significantly. Consider one-on-one assistance."
            
        return follow_up
