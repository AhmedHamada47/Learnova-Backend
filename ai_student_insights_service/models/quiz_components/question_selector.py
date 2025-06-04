"""
Question Selector Component

Handles intelligent question selection based on learning objectives and student profiles.
"""

import numpy as np
import pandas as pd
from sklearn.ensemble import RandomForestRegressor
from sklearn.preprocessing import StandardScaler
from typing import Dict, List, Optional, Any
from loguru import logger


class QuestionSelector:
    """
    Intelligent question selection system
    """
    
    def __init__(self, num_questions: int = 5, allow_stretch: bool = True):
        """
        Initialize the question selector
        
        Args:
            num_questions: Default number of questions per quiz
            allow_stretch: Whether to include challenging questions
        """
        self.num_questions = num_questions
        self.allow_stretch = allow_stretch
        
        # ML models
        self.difficulty_model = RandomForestRegressor(n_estimators=100, random_state=42)
        self.performance_scaler = StandardScaler()
        
        # Configuration
        self.time_estimates = {
            'easy': 60,
            'medium': 120,
            'hard': 180
        }
        
        # State
        self.question_features = {}
        self.course_structure = {}
        self.is_fitted = False
        
        logger.info(f"QuestionSelector initialized with {num_questions} questions")
    
    def fit(self, performance_data: pd.DataFrame, question_data: pd.DataFrame, 
            course_structure_data: pd.DataFrame):
        """
        Train the question selection models
        
        Args:
            performance_data: Student performance history
            question_data: Question metadata and difficulty estimates
            course_structure_data: Course structure and concept relationships
        """
        logger.info("Training question selector...")
        
        # Build question features
        self.question_features = self._build_question_features(question_data)
        
        # Build course structure
        self.course_structure = self._build_course_structure(course_structure_data)
        
        # Train difficulty prediction model
        self._train_difficulty_model(performance_data, question_data)
        
        self.is_fitted = True
        logger.info("Question selector training completed")
    
    def select_questions(self, available_questions: List[Dict], student_profile: Dict, 
                        learning_objectives: Dict) -> List[Dict]:
        """
        Select questions based on objectives and constraints
        
        Args:
            available_questions: List of available questions
            student_profile: Student's performance profile
            learning_objectives: Learning objectives and focus areas
            
        Returns:
            List of selected questions with metadata
        """
        if not available_questions:
            return []
        
        logger.debug(f"Selecting {self.num_questions} questions from {len(available_questions)} available")
        
        # Group questions by difficulty
        questions_by_difficulty = self._group_questions_by_difficulty(available_questions)
        
        # Determine question distribution based on learning objectives
        distribution = self._calculate_difficulty_distribution(learning_objectives)
        
        # Select questions according to distribution
        selected_questions = []
        
        for difficulty, ratio in distribution.items():
            questions_pool = questions_by_difficulty[difficulty]
            if not questions_pool:
                continue
            
            num_questions = max(1, int(self.num_questions * ratio))
            num_questions = min(num_questions, len(questions_pool))
            
            # Select questions using smart selection strategy
            selected = self._smart_question_selection(
                questions_pool, num_questions, student_profile, learning_objectives
            )
            
            for question in selected:
                question['purpose'] = self._determine_question_purpose(question, learning_objectives)
                question['estimated_difficulty'] = self._estimate_question_difficulty(
                    question, student_profile
                )
                selected_questions.append(question)
        
        # Ensure we have the right number of questions
        selected_questions = self._adjust_question_count(
            selected_questions, available_questions, student_profile
        )
        
        return selected_questions
    
    def _group_questions_by_difficulty(self, questions: List[Dict]) -> Dict[str, List[Dict]]:
        """Group questions by difficulty level"""
        groups = {
            'easy': [q for q in questions if q['difficulty_level'] == 'easy'],
            'medium': [q for q in questions if q['difficulty_level'] == 'medium'],
            'hard': [q for q in questions if q['difficulty_level'] == 'hard']
        }
        return groups
    
    def _calculate_difficulty_distribution(self, learning_objectives: Dict) -> Dict[str, float]:
        """Calculate the distribution of questions by difficulty"""
        primary_purpose = learning_objectives['primary_purpose']
        
        if primary_purpose == 'remediation':
            distribution = {'easy': 0.6, 'medium': 0.3, 'hard': 0.1}
        elif primary_purpose == 'stretch':
            distribution = {'easy': 0.1, 'medium': 0.4, 'hard': 0.5}
        else:  # reinforcement
            distribution = {'easy': 0.2, 'medium': 0.6, 'hard': 0.2}
        
        # Apply stretch constraint
        if not self.allow_stretch:
            # Redistribute hard questions to medium
            distribution['medium'] += distribution['hard']
            distribution['hard'] = 0
        
        return distribution
    
    def _smart_question_selection(self, questions_pool: List[Dict], num_questions: int,
                                 student_profile: Dict, learning_objectives: Dict) -> List[Dict]:
        """Smart selection of questions using various criteria"""
        if len(questions_pool) <= num_questions:
            return questions_pool
        
        # Calculate selection scores for each question
        scored_questions = []
        
        for question in questions_pool:
            score = self._calculate_question_score(question, student_profile, learning_objectives)
            scored_questions.append((question, score))
        
        # Sort by score and select top questions
        scored_questions.sort(key=lambda x: x[1], reverse=True)
        selected = [q[0] for q in scored_questions[:num_questions]]
        
        return selected
    
    def _calculate_question_score(self, question: Dict, student_profile: Dict, 
                                 learning_objectives: Dict) -> float:
        """Calculate a score for question selection priority"""
        score = 0.0
        
        # Base score from difficulty alignment
        target_difficulty = learning_objectives['target_difficulty']
        if question['difficulty_level'] == target_difficulty:
            score += 3.0
        elif abs(self._difficulty_to_numeric(question['difficulty_level']) - 
                self._difficulty_to_numeric(target_difficulty)) == 1:
            score += 1.5
        
        # Bonus for focus areas
        if question['difficulty_level'] in learning_objectives.get('focus_areas', []):
            score += 2.0
        
        # Consider question variety (prefer different question types)
        question_type = question.get('question_type', 'multiple_choice')
        if question_type != 'multiple_choice':  # Encourage variety
            score += 0.5
        
        # Time consideration - prefer questions that fit the time limit
        estimated_time = question.get('estimated_time', self.time_estimates.get(question['difficulty_level'], 120))
        time_factor = student_profile['avg_time'] / 120  # Normalize to 2-minute baseline
        adjusted_time = estimated_time * time_factor
        
        if adjusted_time <= 180:  # 3 minutes max
            score += 1.0
        elif adjusted_time <= 300:  # 5 minutes
            score += 0.5
        
        # Randomization component to avoid always selecting the same questions
        score += np.random.uniform(0, 0.5)
        
        return score
    
    def _difficulty_to_numeric(self, difficulty: str) -> int:
        """Convert difficulty level to numeric value"""
        mapping = {'easy': 1, 'medium': 2, 'hard': 3}
        return mapping.get(difficulty, 2)
    
    def _adjust_question_count(self, selected_questions: List[Dict], 
                              available_questions: List[Dict], 
                              student_profile: Dict) -> List[Dict]:
        """Adjust the number of selected questions to match target"""
        if len(selected_questions) > self.num_questions:
            selected_questions = selected_questions[:self.num_questions]
        elif len(selected_questions) < self.num_questions:
            remaining_questions = [
                q for q in available_questions 
                if q['question_id'] not in [sq['question_id'] for sq in selected_questions]
            ]
            
            while len(selected_questions) < self.num_questions and remaining_questions:
                question = remaining_questions.pop(0)
                question['purpose'] = 'reinforcement'
                question['estimated_difficulty'] = self._estimate_question_difficulty(
                    question, student_profile
                )
                selected_questions.append(question)
        
        return selected_questions
    
    def _determine_question_purpose(self, question: Dict, objectives: Dict) -> str:
        """Determine the purpose of including this question"""
        difficulty = question['difficulty_level']
        primary_purpose = objectives['primary_purpose']
        
        if primary_purpose == 'remediation':
            return 'remediation'
        elif primary_purpose == 'stretch' and difficulty == 'hard':
            return 'stretch'
        elif difficulty in objectives.get('focus_areas', []):
            return 'remediation'
        else:
            return 'reinforcement'
    
    def _estimate_question_difficulty(self, question: Dict, student_profile: Dict) -> float:
        """Estimate personalized difficulty for a question"""
        base_difficulty = {'easy': 0.3, 'medium': 0.6, 'hard': 0.9}[question['difficulty_level']]
        
        # Adjust based on student's performance in this difficulty level
        student_performance = student_profile['difficulty_performance'][question['difficulty_level']]
        
        # Higher student performance = lower perceived difficulty
        difficulty_adjustment = (1 - student_performance) * 0.3
        
        # Ensure difficulty stays in valid range
        final_difficulty = max(0.1, min(1.0, base_difficulty + difficulty_adjustment))
        
        return final_difficulty
    
    def get_state(self) -> Dict[str, Any]:
        """Get the current state for saving"""
        return {
            'difficulty_model': self.difficulty_model,
            'performance_scaler': self.performance_scaler,
            'question_features': self.question_features,
            'course_structure': self.course_structure,
            'num_questions': self.num_questions,
            'allow_stretch': self.allow_stretch,
            'time_estimates': self.time_estimates,
            'is_fitted': self.is_fitted
        }
    
    def set_state(self, state: Dict[str, Any]):
        """Set the state from loaded data"""
        self.difficulty_model = state.get('difficulty_model', RandomForestRegressor(n_estimators=100, random_state=42))
        self.performance_scaler = state.get('performance_scaler', StandardScaler())
        self.question_features = state.get('question_features', {})
        self.course_structure = state.get('course_structure', {})
        self.num_questions = state.get('num_questions', 5)
        self.allow_stretch = state.get('allow_stretch', True)
        self.time_estimates = state.get('time_estimates', {'easy': 60, 'medium': 120, 'hard': 180})
        self.is_fitted = state.get('is_fitted', False)
    
    def _build_question_features(self, question_data: pd.DataFrame) -> Dict[str, Dict]:
        """Build feature representations for questions"""
        features = {}
        
        for _, question in question_data.iterrows():
            question_id = question['question_id']
            
            difficulty_mapping = {'easy': 1, 'medium': 2, 'hard': 3}
            numeric_difficulty = difficulty_mapping.get(question['difficulty_level'], 2)
            
            features[question_id] = {
                'course_idea_id': question['course_idea_id'],
                'difficulty_level': question['difficulty_level'],
                'numeric_difficulty': numeric_difficulty,
                'estimated_time': self.time_estimates.get(question['difficulty_level'], 120),
                'tags': question.get('tags', []),
                'question_type': question.get('question_type', 'multiple_choice'),
                'cognitive_level': question.get('cognitive_level', 'apply')
            }
        
        return features
    
    def _build_course_structure(self, course_structure_data: pd.DataFrame) -> Dict[str, Dict]:
        """Build course structure and concept relationships"""
        structure = {}
        
        for _, concept in course_structure_data.iterrows():
            course_idea_id = concept['course_idea_id']
            
            structure[course_idea_id] = {
                'course_id': concept['course_id'],
                'name': concept.get('name', f'Concept {course_idea_id}'),
                'prerequisites': concept.get('prerequisite_ids', []),
                'difficulty_order': concept.get('difficulty_order', 1),
                'learning_objectives': concept.get('learning_objectives', []),
                'estimated_duration_minutes': concept.get('estimated_duration_minutes', 30)
            }
        
        return structure
    
    def _train_difficulty_model(self, performance_data: pd.DataFrame, question_data: pd.DataFrame):
        """Train a model to predict question difficulty for students"""
        merged_data = performance_data.merge(
            question_data[['question_id', 'difficulty_level']], 
            on='question_id', 
            how='left'
        )
        
        difficulty_mapping = {'easy': 1, 'medium': 2, 'hard': 3}
        merged_data['difficulty_numeric'] = merged_data['difficulty_level'].map(difficulty_mapping)
        
        student_features = []
        target_scores = []
        
        for student_id in merged_data['student_id'].unique():
            student_data = merged_data[merged_data['student_id'] == student_id]
            
            if len(student_data) < 5:
                continue
            
            overall_accuracy = student_data['correct'].mean()
            avg_time = student_data['time_taken'].mean()
            
            easy_acc = student_data[student_data['difficulty_level'] == 'easy']['correct'].mean()
            medium_acc = student_data[student_data['difficulty_level'] == 'medium']['correct'].mean()
            hard_acc = student_data[student_data['difficulty_level'] == 'hard']['correct'].mean()
            
            easy_acc = easy_acc if not pd.isna(easy_acc) else overall_accuracy
            medium_acc = medium_acc if not pd.isna(medium_acc) else overall_accuracy
            hard_acc = hard_acc if not pd.isna(hard_acc) else overall_accuracy
            
            student_features.append([
                overall_accuracy, avg_time / 300, easy_acc, medium_acc, hard_acc
            ])
            target_scores.append(overall_accuracy)
        
        if len(student_features) < 10:
            logger.warning("Insufficient data for difficulty model training")
            return
        
        X = np.array(student_features)
        y = np.array(target_scores)
        
        X_scaled = self.performance_scaler.fit_transform(X)
        self.difficulty_model.fit(X_scaled, y)
        
        logger.info(f"Difficulty model trained on {len(X)} student profiles")


# Export the class
__all__ = ["QuestionSelector"]
