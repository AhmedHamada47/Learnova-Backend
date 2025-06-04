"""
Student Profiler Component

Handles building and managing student profiles based on performance history.
"""

import numpy as np
import pandas as pd
from sklearn.cluster import KMeans
from typing import Dict, List, Optional, Any
from datetime import datetime
from loguru import logger

from services.neo4j_client import Neo4jClient


class StudentProfiler:
    """
    Manages student profiles and learning patterns
    """
    
    def __init__(self):
        """Initialize the student profiler"""
        self.student_profiles = {}
        self.student_clusterer = KMeans(n_clusters=5, random_state=42)
        self.is_fitted = False
        
        # Service clients
        self.neo4j_client = Neo4jClient()
        
        logger.info("StudentProfiler initialized")
    
    def fit(self, performance_data: pd.DataFrame):
        """
        Build student profiles from performance data
        
        Args:
            performance_data: DataFrame with student performance history
        """
        logger.info("Building student profiles...")
        
        # Build profiles for each student
        self.student_profiles = self._build_student_profiles(performance_data)
        
        # Train student clustering
        self._train_student_clustering()
        
        self.is_fitted = True
        logger.info(f"Student profiler fitted with {len(self.student_profiles)} profiles")
    
    def get_profile(self, student_id: str, tenant_id: str) -> Dict[str, Any]:
        """
        Get or create student profile
        
        Args:
            student_id: Student ID
            tenant_id: Tenant ID
            
        Returns:
            Student profile dictionary
        """
        if student_id in self.student_profiles:
            return self.student_profiles[student_id]
        
        # Query recent performance from Neo4j
        try:
            with self.neo4j_client.driver.session() as session:
                query = """
                MATCH (s:Student {user_id: $student_id, tenant_id: $tenant_id})-[a:ANSWERED]->(q:Question)
                RETURN q.question_id as question_id, a.is_correct as correct, a.time_taken as time_taken,
                       q.hardness as difficulty_level, a.created_at as timestamp
                ORDER BY a.created_at DESC
                LIMIT 100
                """
                
                result = session.run(query, {
                    'student_id': student_id,
                    'tenant_id': tenant_id
                })
                
                # Convert Neo4j result to list of dictionaries
                performance_records = []
                for record in result:
                    # Convert hardness to difficulty level string
                    hardness = record['difficulty_level']
                    try:
                        hardness_int = int(hardness) if hardness is not None else 2
                    except (ValueError, TypeError):
                        hardness_int = 2
                    
                    if hardness_int <= 1:
                        difficulty = 'easy'
                    elif hardness_int <= 2:
                        difficulty = 'medium'
                    else:
                        difficulty = 'hard'
                    
                    performance_records.append({
                        'question_id': record['question_id'],
                        'correct': record['correct'],
                        'time_taken': record['time_taken'],
                        'difficulty_level': difficulty,
                        'timestamp': record['timestamp']
                    })
                
                if performance_records:
                    # Build profile from recent data
                    df = pd.DataFrame(performance_records)
                    df['student_id'] = student_id
                    profile = self._build_student_profiles(df).get(student_id, {})
                else:
                    # Default profile for new students
                    profile = self._create_default_profile()
            
            # Cache the profile
            self.student_profiles[student_id] = profile
            return profile
            
        except Exception as e:
            logger.error(f"Error getting student profile: {str(e)}")
            # Return default profile
            return self._create_default_profile()
    
    def update(self, new_performance_data: pd.DataFrame):
        """
        Update student profiles with new performance data
        
        Args:
            new_performance_data: New performance data
        """
        logger.info("Updating student profiles with new data")
        
        try:
            # Update profiles with new data
            new_profiles = self._build_student_profiles(new_performance_data)
            self.student_profiles.update(new_profiles)
            
            # Retrain clustering if we have enough data
            if len(self.student_profiles) >= 10:
                self._train_student_clustering()
            
            logger.info(f"Updated {len(new_profiles)} student profiles")
            
        except Exception as e:
            logger.error(f"Error updating student profiles: {str(e)}")
    
    def get_state(self) -> Dict[str, Any]:
        """Get the current state for saving"""
        return {
            'student_profiles': self.student_profiles,
            'student_clusterer': self.student_clusterer,
            'is_fitted': self.is_fitted
        }
    
    def set_state(self, state: Dict[str, Any]):
        """Set the state from loaded data"""
        self.student_profiles = state.get('student_profiles', {})
        self.student_clusterer = state.get('student_clusterer', KMeans(n_clusters=5, random_state=42))
        self.is_fitted = state.get('is_fitted', False)
    
    def _build_student_profiles(self, performance_data: pd.DataFrame) -> Dict[str, Dict]:
        """Build detailed profiles for each student"""
        profiles = {}
        
        for student_id in performance_data['student_id'].unique():
            student_data = performance_data[performance_data['student_id'] == student_id]
            
            # Calculate performance metrics
            accuracy = student_data['correct'].mean()
            avg_time = student_data['time_taken'].mean()
            total_attempts = len(student_data)
            
            # Calculate difficulty performance
            difficulty_performance = {}
            for difficulty in ['easy', 'medium', 'hard']:
                difficulty_mask = student_data['difficulty_level'] == difficulty
                if difficulty_mask.sum() > 0:
                    difficulty_performance[difficulty] = student_data[difficulty_mask]['correct'].mean()
                else:
                    difficulty_performance[difficulty] = 0.5  # Default neutral
            
            # Calculate learning velocity (improvement over time)
            if len(student_data) > 10:
                recent_performance = student_data.tail(10)['correct'].mean()
                early_performance = student_data.head(10)['correct'].mean()
                learning_velocity = recent_performance - early_performance
            else:
                learning_velocity = 0.0
            
            # Calculate consistency (standard deviation of performance)
            consistency = 1.0 - student_data['correct'].std() if len(student_data) > 1 else 1.0
            
            profiles[student_id] = {
                'accuracy': accuracy,
                'avg_time': avg_time,
                'total_attempts': total_attempts,
                'difficulty_performance': difficulty_performance,
                'learning_velocity': learning_velocity,
                'consistency': consistency,
                'last_activity': student_data['timestamp'].max() if 'timestamp' in student_data.columns else None,
                'cluster': 0  # Will be set during clustering
            }
        
        logger.debug(f"Built profiles for {len(profiles)} students")
        return profiles
    
    def _train_student_clustering(self):
        """Train student clustering for personalization"""
        if len(self.student_profiles) < 5:
            logger.warning("Insufficient students for clustering")
            return
        
        # Build student feature matrix
        student_features = []
        student_ids = []
        
        for student_id, profile in self.student_profiles.items():
            # Create feature vector
            features = [
                profile['accuracy'],
                profile['avg_time'] / 300,  # Normalize time (5 minutes baseline)
                profile['learning_velocity'],
                profile['difficulty_performance']['easy'],
                profile['difficulty_performance']['medium'],
                profile['difficulty_performance']['hard'],
                profile['consistency']
            ]
            
            student_features.append(features)
            student_ids.append(student_id)
        
        # Perform clustering
        X = np.array(student_features)
        n_clusters = min(5, len(student_features) // 2)  # Adaptive cluster count
        
        if n_clusters < 2:
            logger.warning("Too few students for meaningful clustering")
            return
        
        self.student_clusterer = KMeans(n_clusters=n_clusters, random_state=42)
        cluster_labels = self.student_clusterer.fit_predict(X)
        
        # Store cluster assignments
        for student_id, cluster_id in zip(student_ids, cluster_labels):
            self.student_profiles[student_id]['cluster'] = int(cluster_id)
        
        logger.info(f"Student clustering completed with {n_clusters} clusters")
    
    def _create_default_profile(self) -> Dict[str, Any]:
        """Create a default profile for new students"""
        return {
            'accuracy': 0.7,  # Assume average performance
            'avg_time': 120,  # Average time (2 minutes)
            'total_attempts': 0,
            'difficulty_performance': {'easy': 0.8, 'medium': 0.7, 'hard': 0.5},
            'learning_velocity': 0.0,
            'consistency': 0.7,
            'last_activity': None,
            'cluster': 0  # Default cluster
        }
    
    def get_student_cluster_info(self, student_id: str) -> Dict[str, Any]:
        """Get cluster information for a student"""
        if student_id not in self.student_profiles:
            return {'cluster': 0, 'cluster_characteristics': 'Unknown'}
        
        cluster_id = self.student_profiles[student_id]['cluster']
        
        # Get characteristics of students in the same cluster
        cluster_students = [
            profile for profile in self.student_profiles.values()
            if profile['cluster'] == cluster_id
        ]
        
        if not cluster_students:
            return {'cluster': cluster_id, 'cluster_characteristics': 'No other students in cluster'}
        
        # Calculate cluster characteristics
        avg_accuracy = np.mean([s['accuracy'] for s in cluster_students])
        avg_velocity = np.mean([s['learning_velocity'] for s in cluster_students])
        
        if avg_accuracy > 0.8 and avg_velocity > 0.1:
            characteristics = 'High-performing, fast learners'
        elif avg_accuracy > 0.8:
            characteristics = 'High-performing, steady learners'
        elif avg_velocity > 0.1:
            characteristics = 'Improving learners'
        elif avg_accuracy < 0.5:
            characteristics = 'Struggling learners'
        else:
            characteristics = 'Average learners'
        
        return {
            'cluster': cluster_id,
            'cluster_characteristics': characteristics,
            'cluster_size': len(cluster_students),
            'cluster_avg_accuracy': avg_accuracy,
            'cluster_avg_velocity': avg_velocity
        }


# Export the class
__all__ = ["StudentProfiler"]
