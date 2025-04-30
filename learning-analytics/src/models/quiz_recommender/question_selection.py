import pandas as pd
from typing import List, Dict, Any, Optional, Set
from loguru import logger
import random
from sklearn.preprocessing import StandardScaler
from sklearn.neighbors import KNeighborsClassifier

class QuestionSelector:
    """Handles question selection for quizzes"""
    
    def __init__(self):
        """Initialize the question selector"""
        self.association_rules = {}
        self.concept_difficulties = {}
        self.scaler = None
        self.classifier = None
        self.is_fitted = False
    
    def set_model_components(self, association_rules, concept_difficulties, scaler, classifier):
        """
        Set model components from the trainer
        
        Args:
            association_rules: Association rules between concepts
            concept_difficulties: Average difficulty for each concept
            scaler: Trained feature scaler
            classifier: Trained difficulty classifier
        """
        self.association_rules = association_rules
        self.concept_difficulties = concept_difficulties
        self.scaler = scaler
        self.classifier = classifier
        self.is_fitted = True
    
    def get_related_concepts(self, concept_ids: List[str]) -> List[Dict[str, Any]]:
        """
        Get concepts related to the given concepts based on association rules
        
        Args:
            concept_ids: List of concept IDs
            
        Returns:
            List of related concepts with metadata
        """
        related = []
        seen_concepts = set(concept_ids)
        
        for concept_id in concept_ids:
            if concept_id in self.association_rules:
                for related_concept in self.association_rules[concept_id]:
                    related_id = related_concept['concept_id']
                    
                    # Skip if we already have this concept
                    if related_id in seen_concepts:
                        continue
                        
                    related.append({
                        'id': related_id,
                        'relation_strength': related_concept['confidence'],
                        'support': related_concept['support'],
                        'source_concept': concept_id
                    })
                    
                    seen_concepts.add(related_id)
        
        # Sort by relation strength
        related = sorted(related, key=lambda x: x['relation_strength'], reverse=True)
        
        # Limit to top 3 related concepts
        return related[:3]
    
    def predict_question_difficulty(self, student_id: str, student_data: pd.DataFrame, question_id: str, 
                                   concept_id: str) -> str:
        """
        Predict difficulty level of a question for a specific student
        
        Args:
            student_id: ID of the student
            student_data: DataFrame with the student's performance data
            question_id: ID of the question
            concept_id: ID of the concept
            
        Returns:
            Difficulty level (easy, medium, challenging)
        """
        # If we don't have a trained classifier or the concept isn't in our data,
        # fall back to the concept's average difficulty
        if not self.is_fitted or concept_id not in self.concept_difficulties:
            # Default to medium if we don't have data
            avg_difficulty = self.concept_difficulties.get(concept_id, 2.0)
            
            if avg_difficulty < 1.5:
                return "easy"
            elif avg_difficulty < 2.5:
                return "medium"
            else:
                return "challenging"
        
        try:
            # Create feature vector for the student
            student_features = self._create_student_feature_vector(student_id, student_data)
            
            if student_features is None:
                # If we can't create features, fall back to concept average
                avg_difficulty = self.concept_difficulties.get(concept_id, 2.0)
            else:
                # Predict difficulty (1-3)
                X = self.scaler.transform([student_features])
                predicted_difficulty = self.classifier.predict(X)[0]
                
                # Adjust based on concept's average difficulty
                concept_avg = self.concept_difficulties.get(concept_id, 2.0)
                avg_difficulty = (predicted_difficulty + concept_avg) / 2
            
            # Convert numerical difficulty to category
            if avg_difficulty < 1.5:
                return "easy"
            elif avg_difficulty < 2.5:
                return "medium"
            else:
                return "challenging"
                
        except Exception as e:
            logger.error(f"Error predicting question difficulty: {str(e)}")
            return "medium"  # Default to medium difficulty
    
    def _create_student_feature_vector(self, student_id: str, student_data: pd.DataFrame) -> Optional[List[float]]:
        """
        Create feature vector for a student based on their performance
        
        Args:
            student_id: ID of the student
            student_data: DataFrame with the student's performance data
            
        Returns:
            Feature vector or None if insufficient data
        """
        try:
            # Group by concept
            grouped = student_data.groupby('concept_id').agg(
                correct_count=('is_correct', 'sum'),
                total_count=('is_correct', 'count'),
                avg_time=('time_taken_seconds', 'mean')
            ).reset_index()
            
            if len(grouped) == 0:
                return None
                
            # Calculate metrics
            grouped['accuracy'] = grouped['correct_count'] / grouped['total_count']
            
            # Create feature dictionary
            features = {}
            
            for _, row in grouped.iterrows():
                concept_id = row['concept_id']
                features[f'accuracy_{concept_id}'] = row['accuracy']
                
                # Calculate normalized time if we have the concept's average time
                if concept_id in self.concept_difficulties:
                    features[f'time_{concept_id}'] = row['avg_time']
                else:
                    features[f'time_{concept_id}'] = 1.0  # Default to average
            
            # Create vector in the same order as the trained model
            feature_vector = []
            for feature_name in self.scaler.feature_names_in_:
                feature_vector.append(features.get(feature_name, 0.0))
                
            return feature_vector
            
        except Exception as e:
            logger.error(f"Error creating student feature vector: {str(e)}")
            return None
    
    def select_questions(self, 
                        student_id: str,
                        tenant_id: str,
                        weak_concepts: List[str],
                        related_concepts: List[Dict[str, Any]],
                        available_questions: pd.DataFrame,
                        student_performance: pd.DataFrame,
                        question_count: int,
                        include_stretch: bool) -> List[Dict[str, Any]]:
        """
        Select questions for the quiz
        
        Args:
            student_id: ID of the student
            tenant_id: ID of the tenant
            weak_concepts: List of weak concept IDs
            related_concepts: List of related concepts
            available_questions: DataFrame of available questions
            student_performance: DataFrame of the student's past performance
            question_count: Number of questions to select
            include_stretch: Whether to include stretch questions
            
        Returns:
            List of selected questions with metadata
        """
        selected_questions = []
        
        # Get questions the student has already answered
        answered_question_ids = set()
        if not student_performance.empty and 'question_id' in student_performance.columns:
            answered_question_ids = set(student_performance['question_id'].unique())
        
        # Filter out questions the student has already answered correctly
        correct_question_ids = set()
        if not student_performance.empty and 'question_id' in student_performance.columns and 'is_correct' in student_performance.columns:
            correct_answers = student_performance[student_performance['is_correct'] == True]
            correct_question_ids = set(correct_answers['question_id'].unique())
            
        # Convert concepts to a set for faster lookup
        weak_concept_set = set(weak_concepts)
        related_concept_set = {c['id'] for c in related_concepts}
        
        # 1. Start with a warm-up question (easy)
        warmup_question = self._select_warmup_question(
            available_questions, 
            weak_concept_set, 
            related_concept_set, 
            correct_question_ids
        )
        
        if warmup_question is not None:
            selected_questions.append({
                'question_id': warmup_question['question_id'],
                'order': 1,
                'concept_id': warmup_question['concept_id'],
                'selection_reason': {
                    'primary': 'CONFIDENCE_BUILDER',
                    'description': 'Included as a warm-up to build confidence',
                    'predicted_success_rate': 0.85
                },
                'difficulty_for_student': 'easy',
                'time_estimate_seconds': 60
            })
            
            # Remove this question from consideration
            available_questions = available_questions[available_questions['question_id'] != warmup_question['question_id']]
        
        # 2. Add questions targeting the weak concepts
        remaining_slots = question_count - len(selected_questions)
        weak_concept_questions_count = min(len(weak_concepts), remaining_slots - 1 if include_stretch else remaining_slots)
        
        for i in range(weak_concept_questions_count):
            concept_id = weak_concepts[i % len(weak_concepts)]
            
            # Get questions for this concept
            concept_questions = available_questions[available_questions['concept_id'] == concept_id]
            
            # Prioritize questions not answered correctly before
            unanswered_questions = concept_questions[~concept_questions['question_id'].isin(correct_question_ids)]
            
            # If no unanswered questions, fall back to all questions for this concept
            if len(unanswered_questions) == 0:
                unanswered_questions = concept_questions
                
            # If we still have no questions, skip this concept
            if len(unanswered_questions) == 0:
                continue
                
            # Select a question randomly
            question = unanswered_questions.sample(1).iloc[0]
            
            # Predict difficulty for this student
            difficulty = self.predict_question_difficulty(
                student_id, 
                student_performance, 
                question['question_id'], 
                concept_id
            )
            
            # Add to selected questions
            selected_questions.append({
                'question_id': question['question_id'],
                'order': len(selected_questions) + 1,
                'concept_id': concept_id,
                'selection_reason': {
                    'primary': 'WEAKNESS_TARGETING',
                    'description': f'Directly addresses a weakness in {concept_id}',
                    'predicted_success_rate': 0.5
                },
                'difficulty_for_student': difficulty,
                'time_estimate_seconds': 120 if difficulty == 'medium' else (180 if difficulty == 'challenging' else 90)
            })
            
            # Remove this question from consideration
            available_questions = available_questions[available_questions['question_id'] != question['question_id']]
        
        # 3. Add questions from related concepts
        remaining_slots = question_count - len(selected_questions)
        related_concept_questions_count = min(len(related_concepts), remaining_slots - 1 if include_stretch else remaining_slots)
        
        for i in range(related_concept_questions_count):
            if i >= len(related_concepts):
                break
                
            concept_data = related_concepts[i]
            concept_id = concept_data['id']
            
            # Get questions for this concept
            concept_questions = available_questions[available_questions['concept_id'] == concept_id]
            
            # Prioritize questions not answered before
            unanswered_questions = concept_questions[~concept_questions['question_id'].isin(answered_question_ids)]
            
            # If no unanswered questions, fall back to all questions for this concept
            if len(unanswered_questions) == 0:
                unanswered_questions = concept_questions
                
            # If we still have no questions, skip this concept
            if len(unanswered_questions) == 0:
                continue
                
            # Select a question randomly
            question = unanswered_questions.sample(1).iloc[0]
            
            # Predict difficulty for this student
            difficulty = self.predict_question_difficulty(
                student_id, 
                student_performance, 
                question['question_id'], 
                concept_id
            )
            
            # Add to selected questions
            selected_questions.append({
                'question_id': question['question_id'],
                'order': len(selected_questions) + 1,
                'concept_id': concept_id,
                'selection_reason': {
                    'primary': 'RELATED_CONCEPT',
                    'description': f'Related to weak concept {concept_data["source_concept"]}',
                    'association_rule_confidence': concept_data['relation_strength'],
                    'predicted_success_rate': 0.6
                },
                'difficulty_for_student': difficulty,
                'time_estimate_seconds': 120 if difficulty == 'medium' else (180 if difficulty == 'challenging' else 90)
            })
            
            # Remove this question from consideration
            available_questions = available_questions[available_questions['question_id'] != question['question_id']]
        
        # 4. Add a stretch question if requested
        if include_stretch and len(selected_questions) < question_count:
            # Find a challenging question
            challenging_question = self._select_stretch_question(
                available_questions, 
                weak_concept_set, 
                related_concept_set, 
                answered_question_ids
            )
            
            if challenging_question is not None:
                selected_questions.append({
                    'question_id': challenging_question['question_id'],
                    'order': len(selected_questions) + 1,
                    'concept_id': challenging_question['concept_id'],
                    'selection_reason': {
                        'primary': 'STRETCH_CHALLENGE',
                        'description': 'Challenging question to push learning boundaries',
                        'predicted_success_rate': 0.3
                    },
                    'difficulty_for_student': 'challenging',
                    'time_estimate_seconds': 240,
                    'hints_available': True
                })
                
                # Remove this question from consideration
                available_questions = available_questions[available_questions['question_id'] != challenging_question['question_id']]
        
        # 5. Fill remaining slots with questions from any concept
        remaining_slots = question_count - len(selected_questions)
        
        if remaining_slots > 0 and not available_questions.empty:
            # Prioritize questions not answered before
            unanswered_questions = available_questions[~available_questions['question_id'].isin(answered_question_ids)]
            
            # If no unanswered questions, fall back to all available questions
            if len(unanswered_questions) == 0:
                unanswered_questions = available_questions
                
            # Limit to the number of slots we need to fill
            fill_questions = unanswered_questions.sample(min(remaining_slots, len(unanswered_questions)))
            
            for _, question in fill_questions.iterrows():
                concept_id = question['concept_id']
                
                # Predict difficulty for this student
                difficulty = self.predict_question_difficulty(
                    student_id, 
                    student_performance, 
                    question['question_id'], 
                    concept_id
                )
                
                # Determine selection reason
                if concept_id in weak_concept_set:
                    selection_reason = {
                        'primary': 'WEAKNESS_TARGETING',
                        'description': f'Additional practice on weak concept {concept_id}',
                        'predicted_success_rate': 0.5
                    }
                elif concept_id in related_concept_set:
                    selection_reason = {
                        'primary': 'RELATED_CONCEPT',
                        'description': f'Related to weak concepts',
                        'predicted_success_rate': 0.6
                    }
                else:
                    selection_reason = {
                        'primary': 'CONCEPT_REINFORCEMENT',
                        'description': 'General reinforcement of curriculum concepts',
                        'predicted_success_rate': 0.7
                    }
                
                # Add to selected questions
                selected_questions.append({
                    'question_id': question['question_id'],
                    'order': len(selected_questions) + 1,
                    'concept_id': concept_id,
                    'selection_reason': selection_reason,
                    'difficulty_for_student': difficulty,
                    'time_estimate_seconds': 120 if difficulty == 'medium' else (180 if difficulty == 'challenging' else 90)
                })
        
        # Ensure questions are ordered correctly
        selected_questions = sorted(selected_questions, key=lambda q: q['order'])
        
        # Update order numbers to be sequential
        for i, question in enumerate(selected_questions):
            question['order'] = i + 1
            
        return selected_questions
    
    def _select_warmup_question(self, 
                               available_questions: pd.DataFrame,
                               weak_concepts: Set[str],
                               related_concepts: Set[str],
                               already_correct_questions: Set[str]) -> Optional[Dict[str, Any]]:
        """
        Select a warm-up question (easy difficulty)
        
        Args:
            available_questions: DataFrame of available questions
            weak_concepts: Set of weak concept IDs
            related_concepts: Set of related concept IDs
            already_correct_questions: Set of question IDs the student has already answered correctly
            
        Returns:
            Selected question or None if not found
        """
        # Start with questions from weak concepts
        candidate_questions = available_questions[available_questions['concept_id'].isin(weak_concepts)]
        
        # Filter to easy questions if we have difficulty information
        if 'difficulty' in candidate_questions.columns:
            easy_questions = candidate_questions[candidate_questions['difficulty'] == 1]
            
            # If we have easy questions, prefer those
            if len(easy_questions) > 0:
                candidate_questions = easy_questions
        
        # Filter out questions the student has already answered correctly
        unanswered_questions = candidate_questions[~candidate_questions['question_id'].isin(already_correct_questions)]
        
        # If we have unanswered questions, prefer those
        if len(unanswered_questions) > 0:
            candidate_questions = unanswered_questions
            
        # If we have candidates, select one randomly
        if len(candidate_questions) > 0:
            return candidate_questions.sample(1).iloc[0].to_dict()
            
        # If we don't have questions from weak concepts, try related concepts
        candidate_questions = available_questions[available_questions['concept_id'].isin(related_concepts)]
        
        # Filter to easy questions if we have difficulty information
        if 'difficulty' in candidate_questions.columns:
            easy_questions = candidate_questions[candidate_questions['difficulty'] == 1]
            
            # If we have easy questions, prefer those
            if len(easy_questions) > 0:
                candidate_questions = easy_questions
        
        # Filter out questions the student has already answered correctly
        unanswered_questions = candidate_questions[~candidate_questions['question_id'].isin(already_correct_questions)]
        
        # If we have unanswered questions, prefer those
        if len(unanswered_questions) > 0:
            candidate_questions = unanswered_questions
            
        # If we have candidates, select one randomly
        if len(candidate_questions) > 0:
            return candidate_questions.sample(1).iloc[0].to_dict()
            
        # If we still don't have a question, just pick any easy question
        if 'difficulty' in available_questions.columns:
            easy_questions = available_questions[available_questions['difficulty'] == 1]
            
            if len(easy_questions) > 0:
                return easy_questions.sample(1).iloc[0].to_dict()
                
        # Last resort: just pick any question
        if len(available_questions) > 0:
            return available_questions.sample(1).iloc[0].to_dict()
            
        return None
    
    def _select_stretch_question(self, 
                                available_questions: pd.DataFrame,
                                weak_concepts: Set[str],
                                related_concepts: Set[str],
                                already_answered_questions: Set[str]) -> Optional[Dict[str, Any]]:
        """
        Select a stretch question (challenging difficulty)
        
        Args:
            available_questions: DataFrame of available questions
            weak_concepts: Set of weak concept IDs
            related_concepts: Set of related concept IDs
            already_answered_questions: Set of question IDs the student has already answered
            
        Returns:
            Selected question or None if not found
        """
        # Start with questions from weak concepts
        candidate_questions = available_questions[available_questions['concept_id'].isin(weak_concepts)]
        
        # Filter to challenging questions if we have difficulty information
        if 'difficulty' in candidate_questions.columns:
            challenging_questions = candidate_questions[candidate_questions['difficulty'] == 3]
            
            # If we have challenging questions, prefer those
            if len(challenging_questions) > 0:
                candidate_questions = challenging_questions
        
        # Filter out questions the student has already answered
        unanswered_questions = candidate_questions[~candidate_questions['question_id'].isin(already_answered_questions)]
        
        # If we have unanswered questions, prefer those
        if len(unanswered_questions) > 0:
            candidate_questions = unanswered_questions
            
        # If we have candidates, select one randomly
        if len(candidate_questions) > 0:
            return candidate_questions.sample(1).iloc[0].to_dict()
            
        # If we don't have questions from weak concepts, try related concepts
        candidate_questions = available_questions[available_questions['concept_id'].isin(related_concepts)]
        
        # Filter to challenging questions if we have difficulty information
        if 'difficulty' in candidate_questions.columns:
            challenging_questions = candidate_questions[candidate_questions['difficulty'] == 3]
            
            # If we have challenging questions, prefer those
            if len(challenging_questions) > 0:
                candidate_questions = challenging_questions
        
        # Filter out questions the student has already answered
        unanswered_questions = candidate_questions[~candidate_questions['question_id'].isin(already_answered_questions)]
        
        # If we have unanswered questions, prefer those
        if len(unanswered_questions) > 0:
            candidate_questions = unanswered_questions
            
        # If we have candidates, select one randomly
        if len(candidate_questions) > 0:
            return candidate_questions.sample(1).iloc[0].to_dict()
            
        # If we still don't have a question, just pick any challenging question
        if 'difficulty' in available_questions.columns:
            challenging_questions = available_questions[available_questions['difficulty'] == 3]
            
            if len(challenging_questions) > 0:
                return challenging_questions.sample(1).iloc[0].to_dict()
                
        # Last resort: just pick any question
        if len(available_questions) > 0:
            return available_questions.sample(1).iloc[0].to_dict()
            
        return None
