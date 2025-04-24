import numpy as np
import pandas as pd
from sklearn.preprocessing import StandardScaler
from sklearn.neighbors import KNeighborsClassifier
from loguru import logger

class StudentModelTrainer:
    """Handles training of the quiz recommender model components"""
    
    def __init__(self):
        """Initialize the model trainer"""
        self.scaler = StandardScaler()
        self.classifier = KNeighborsClassifier(n_neighbors=3)
        self.association_rules = {}  # concept_id -> related_concepts with confidence scores
        self.concept_difficulties = {}  # concept_id -> average difficulty
        self.is_fitted = False
    
    def fit(self, performance_data: pd.DataFrame, questions_data: pd.DataFrame):
        """
        Train all model components
        
        Args:
            performance_data: DataFrame with student performance data
            questions_data: DataFrame with question data
        """
        # Calculate student-concept matrix (for difficulty classification)
        student_concept_matrix = self._create_student_concept_matrix(performance_data)
        
        # Compute concept associations (for recommendation)
        self._compute_concept_associations(performance_data)
        
        # Calculate concept difficulties
        self._calculate_concept_difficulties(performance_data, questions_data)
        
        # Train the classifier for difficulty prediction
        self._train_difficulty_classifier(student_concept_matrix, questions_data)
        
        self.is_fitted = True
    
    def _create_student_concept_matrix(self, performance_data: pd.DataFrame) -> pd.DataFrame:
        """
        Create a matrix of student performance by concept
        
        Args:
            performance_data: DataFrame with performance data
            
        Returns:
            DataFrame with students as rows and concepts as columns
        """
        # Calculate accuracy and average time by student and concept
        grouped = performance_data.groupby(['student_id', 'concept_id']).agg(
            correct_count=('is_correct', 'sum'),
            total_count=('is_correct', 'count'),
            avg_time=('time_taken_seconds', 'mean')
        ).reset_index()
        
        # Calculate accuracy and normalized time
        grouped['accuracy'] = grouped['correct_count'] / grouped['total_count']
        
        # Normalize time within each concept
        concept_avg_times = grouped.groupby('concept_id')['avg_time'].mean().to_dict()
        grouped['norm_time'] = grouped.apply(
            lambda row: row['avg_time'] / concept_avg_times[row['concept_id']] 
            if concept_avg_times[row['concept_id']] > 0 else 1.0, 
            axis=1
        )
        
        # Create pivot table for accuracy
        accuracy_matrix = grouped.pivot(
            index='student_id', 
            columns='concept_id', 
            values='accuracy'
        ).fillna(0)
        
        # Create pivot table for normalized time
        time_matrix = grouped.pivot(
            index='student_id', 
            columns='concept_id', 
            values='norm_time'
        ).fillna(1)
        
        # Combine features with prefixes
        accuracy_cols = {col: f'accuracy_{col}' for col in accuracy_matrix.columns}
        time_cols = {col: f'time_{col}' for col in time_matrix.columns}
        
        accuracy_matrix = accuracy_matrix.rename(columns=accuracy_cols)
        time_matrix = time_matrix.rename(columns=time_cols)
        
        # Combine matrices
        result = pd.concat([accuracy_matrix, time_matrix], axis=1)
        
        return result
    
    def _compute_concept_associations(self, performance_data: pd.DataFrame):
        """
        Compute association rules between concepts
        
        Args:
            performance_data: DataFrame with performance data
        """
        # Find concepts that students struggle with together
        incorrect_answers = performance_data[performance_data['is_correct'] == False]
        
        # Get concepts grouped by student
        student_concepts = incorrect_answers.groupby('student_id')['concept_id'].apply(list)
        
        # Calculate co-occurrence
        concept_pairs = {}
        concept_counts = {}
        
        for concepts in student_concepts:
            # Count individual concepts
            for concept in concepts:
                concept_counts[concept] = concept_counts.get(concept, 0) + 1
                
            # Count concept pairs
            for i, concept1 in enumerate(concepts):
                for concept2 in concepts[i+1:]:
                    pair = (concept1, concept2)
                    concept_pairs[pair] = concept_pairs.get(pair, 0) + 1
        
        # Calculate confidence for each pair
        self.association_rules = {}
        for (concept1, concept2), count in concept_pairs.items():
            # Confidence(A→B) = Count(A,B) / Count(A)
            if concept1 in concept_counts and concept_counts[concept1] > 0:
                confidence1to2 = count / concept_counts[concept1]
                
                if concept1 not in self.association_rules:
                    self.association_rules[concept1] = []
                    
                self.association_rules[concept1].append({
                    'concept_id': concept2,
                    'confidence': confidence1to2,
                    'support': count / len(student_concepts)
                })
                
            # Also calculate B→A confidence
            if concept2 in concept_counts and concept_counts[concept2] > 0:
                confidence2to1 = count / concept_counts[concept2]
                
                if concept2 not in self.association_rules:
                    self.association_rules[concept2] = []
                    
                self.association_rules[concept2].append({
                    'concept_id': concept1,
                    'confidence': confidence2to1,
                    'support': count / len(student_concepts)
                })
                
        # Sort related concepts by confidence
        for concept_id in self.association_rules:
            self.association_rules[concept_id] = sorted(
                self.association_rules[concept_id],
                key=lambda x: x['confidence'],
                reverse=True
            )
    
    def _calculate_concept_difficulties(self, performance_data: pd.DataFrame, questions_data: pd.DataFrame):
        """
        Calculate average difficulty for each concept
        
        Args:
            performance_data: DataFrame with performance data
            questions_data: DataFrame with question data
        """
        # Merge question difficulty with performance data
        if 'difficulty' in questions_data.columns:
            merged = performance_data.merge(
                questions_data[['question_id', 'difficulty']],
                on='question_id',
                how='left'
            )
            
            # Calculate average difficulty by concept
            self.concept_difficulties = merged.groupby('concept_id')['difficulty'].mean().to_dict()
        else:
            # If no difficulty data, use correct answer rate as a proxy (inverted)
            concept_accuracy = performance_data.groupby('concept_id')['is_correct'].mean()
            self.concept_difficulties = {
                concept_id: 3 - 2 * accuracy  # Maps from [0,1] to [3,1] (higher accuracy = lower difficulty)
                for concept_id, accuracy in concept_accuracy.items()
            }
    
    def _train_difficulty_classifier(self, student_concept_matrix: pd.DataFrame, questions_data: pd.DataFrame):
        """
        Train a classifier to predict question difficulty for students
        
        Args:
            student_concept_matrix: Matrix of student performance by concept
            questions_data: DataFrame with question data
        """
        if len(student_concept_matrix) == 0 or 'difficulty' not in questions_data.columns:
            logger.warning("Insufficient data for difficulty classifier training")
            return
            
        try:
            # Scale the features
            X = self.scaler.fit_transform(student_concept_matrix)
            
            # Create target variable (question difficulty)
            y = questions_data['difficulty'].values
            
            # Fit the classifier
            self.classifier.fit(X, y)
            
            logger.info("Difficulty classifier trained successfully")
            
        except Exception as e:
            logger.error(f"Error training difficulty classifier: {str(e)}")
