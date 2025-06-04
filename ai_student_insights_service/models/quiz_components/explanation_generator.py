"""
Explanation Generator Component

Generates human-readable explanations for quiz recommendations.
"""

from typing import Dict, List, Any
from loguru import logger


class ExplanationGenerator:
    """
    Generates explanations for quiz recommendations
    """
    
    def __init__(self):
        """Initialize the explanation generator"""
        logger.info("ExplanationGenerator initialized")
    
    def generate_reasoning(self, questions: List[Dict], objectives: Dict, 
                          student_profile: Dict) -> str:
        """
        Generate human-readable explanation for the recommendation
        
        Args:
            questions: List of selected questions
            objectives: Learning objectives
            student_profile: Student's performance profile
            
        Returns:
            Human-readable explanation string
        """
        purpose = objectives['primary_purpose']
        
        # Count questions by difficulty
        difficulty_counts = self._count_by_difficulty(questions)
        
        reasoning_parts = []
        
        # Main purpose explanation
        if purpose == 'remediation':
            reasoning_parts.append(
                "This quiz focuses on reviewing concepts where you need additional practice. "
                "The questions are selected to help strengthen your understanding."
            )
        elif purpose == 'stretch':
            reasoning_parts.append(
                "Based on your strong performance, this quiz includes challenging questions "
                "to help you advance to the next level."
            )
        else:
            reasoning_parts.append(
                "This quiz reinforces your current knowledge with questions that match "
                "your learning level and help build confidence."
            )
        
        # Difficulty distribution explanation
        if difficulty_counts['easy'] > 0:
            reasoning_parts.append(
                f"Includes {difficulty_counts['easy']} easier questions to build confidence."
            )
        
        if difficulty_counts['medium'] > 0:
            reasoning_parts.append(
                f"Features {difficulty_counts['medium']} medium-difficulty questions for skill development."
            )
        
        if difficulty_counts['hard'] > 0:
            reasoning_parts.append(
                f"Contains {difficulty_counts['hard']} challenging questions to test mastery."
            )
        
        return " ".join(reasoning_parts)
    
    def generate_detailed_explanation(self, questions: List[Dict], objectives: Dict, 
                                    student_id: str) -> Dict[str, Any]:
        """
        Generate detailed explanation sections
        
        Args:
            questions: List of selected questions
            objectives: Learning objectives
            student_id: Student ID
            
        Returns:
            Dictionary with detailed explanation sections
        """
        return {
            'selection_strategy': self._explain_selection_strategy(objectives),
            'difficulty_rationale': self._explain_difficulty_distribution(questions),
            'learning_outcomes': self._explain_expected_outcomes(questions, objectives),
            'time_management': self._explain_time_allocation(questions),
            'personalization_factors': self._explain_personalization(student_id, objectives)
        }
    
    def _count_by_difficulty(self, questions: List[Dict]) -> Dict[str, int]:
        """Count questions by difficulty level"""
        return {
            'easy': sum(1 for q in questions if q['difficulty_level'] == 'easy'),
            'medium': sum(1 for q in questions if q['difficulty_level'] == 'medium'),
            'hard': sum(1 for q in questions if q['difficulty_level'] == 'hard')
        }
    
    def _explain_selection_strategy(self, objectives: Dict) -> List[str]:
        """Explain the question selection strategy"""
        strategy = []
        purpose = objectives['primary_purpose']
        
        if purpose == 'remediation':
            strategy.append("Questions selected to address identified weak areas")
            strategy.append("Emphasis on foundational concepts for skill building")
        elif purpose == 'stretch':
            strategy.append("Advanced questions chosen to challenge high performance")
            strategy.append("Focus on complex problem-solving and higher-order thinking")
        else:
            strategy.append("Balanced selection to reinforce current knowledge level")
            strategy.append("Mix of difficulties to maintain engagement and confidence")
        
        return strategy
    
    def _explain_difficulty_distribution(self, questions: List[Dict]) -> List[str]:
        """Explain the difficulty distribution rationale"""
        difficulty_counts = self._count_by_difficulty(questions)
        explanations = []
        total = len(questions)
        
        if total == 0:
            return ["No questions selected"]
        
        if difficulty_counts['easy'] > 0:
            percentage = (difficulty_counts['easy'] / total) * 100
            explanations.append(
                f"{difficulty_counts['easy']} easy questions ({percentage:.0f}%) for confidence building"
            )
        
        if difficulty_counts['medium'] > 0:
            percentage = (difficulty_counts['medium'] / total) * 100
            explanations.append(
                f"{difficulty_counts['medium']} medium questions ({percentage:.0f}%) for skill development"
            )
        
        if difficulty_counts['hard'] > 0:
            percentage = (difficulty_counts['hard'] / total) * 100
            explanations.append(
                f"{difficulty_counts['hard']} hard questions ({percentage:.0f}%) for challenge and growth"
            )
        
        return explanations
    
    def _explain_expected_outcomes(self, questions: List[Dict], objectives: Dict) -> List[str]:
        """Explain expected learning outcomes"""
        outcomes = []
        purpose = objectives['primary_purpose']
        
        if purpose == 'remediation':
            outcomes.append("Strengthen understanding of challenging concepts")
            outcomes.append("Build confidence through targeted practice")
            outcomes.append("Identify remaining knowledge gaps for future study")
        elif purpose == 'stretch':
            outcomes.append("Develop advanced problem-solving skills")
            outcomes.append("Prepare for more complex topics")
            outcomes.append("Demonstrate mastery of current level")
        else:
            outcomes.append("Reinforce key concepts and skills")
            outcomes.append("Maintain knowledge retention")
            outcomes.append("Build fluency and confidence")
        
        return outcomes
    
    def _explain_time_allocation(self, questions: List[Dict]) -> List[str]:
        """Explain time allocation reasoning"""
        if not questions:
            return ["No time allocation needed - no questions selected"]
        
        total_time = sum(q.get('estimated_time_seconds', 120) for q in questions)
        avg_time_per_question = total_time / len(questions)
        
        explanations = [
            f"Total estimated time: {total_time // 60} minutes",
            f"Average {avg_time_per_question // 60:.0f} minutes per question",
            "Time estimates based on question difficulty and your performance history"
        ]
        
        return explanations
    
    def _explain_personalization(self, student_id: str, objectives: Dict) -> List[str]:
        """Explain personalization factors"""
        factors = [
            "Questions selected based on your individual performance history",
            "Difficulty levels adjusted to your current skill level",
            "Content areas chosen to address your specific learning needs"
        ]
        
        if objectives.get('focus_areas'):
            focus_areas_str = ', '.join(objectives['focus_areas'])
            factors.append(
                f"Special focus on areas where improvement is needed: {focus_areas_str}"
            )
        
        return factors


# Export the class
__all__ = ["ExplanationGenerator"]
