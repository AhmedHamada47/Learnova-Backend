"""
Student Weakness Identifier Model

An unsupervised learning model that identifies patterns of student weaknesses
across educational concepts using hierarchical clustering.
"""

import numpy as np
import pandas as pd
from sklearn.cluster import AgglomerativeClustering
from sklearn.preprocessing import StandardScaler
from sklearn.decomposition import PCA
from sklearn.metrics import silhouette_score
from typing import Dict, List, Optional, Tuple, Any
from datetime import datetime
import uuid
from loguru import logger

from services.minio_client import MinioClient
from services.neo4j_client import Neo4jClient


class StudentWeaknessIdentifier:
    """
    Identifies student weakness patterns using unsupervised learning
    """
    
    def __init__(self, n_clusters: Optional[int] = None, linkage: str = 'ward', 
                 min_samples: int = 5):
        """
        Initialize the model
        
        Args:
            n_clusters: Number of clusters (None for automatic selection)
            linkage: Linkage criterion for hierarchical clustering
            min_samples: Minimum samples required for clustering
        """
        self.n_clusters = n_clusters
        self.linkage = linkage
        self.min_samples = min_samples
        self.scaler = StandardScaler()
        self.pca = PCA(n_components=0.95)  # Keep 95% variance
        self.model = None
        self.feature_names = None
        self.is_fitted = False
        
        # Service clients
        self.minio_client = MinioClient()
        self.neo4j_client = Neo4jClient()
    
    def prepare_features(self, performance_data: pd.DataFrame) -> pd.DataFrame:
        """
        Prepare features from raw performance data
        
        Args:
            performance_data: DataFrame with columns:
                - student_id
                - course_idea_id
                - course_idea_name
                - correct_answers
                - total_answers
                - avg_time_taken
        
        Returns:
            Feature matrix with student performance metrics per course idea
        """
        # Calculate accuracy for each student-course_idea pair
        performance_data['accuracy'] = (
            performance_data['correct_answers'] / 
            performance_data['total_answers']
        ).fillna(0)
        
        # Normalize time (convert to z-scores within each course_idea)
        performance_data['normalized_time'] = performance_data.groupby('course_idea_id')['avg_time_taken'].transform(
            lambda x: (x - x.mean()) / x.std() if x.std() > 0 else 0
        )
        
        # Pivot to get features per student
        accuracy_pivot = performance_data.pivot_table(
            index='student_id',
            columns='course_idea_id',
            values='accuracy',
            fill_value=0.5  # Assume average performance for missing data
        )
        
        time_pivot = performance_data.pivot_table(
            index='student_id',
            columns='course_idea_id',
            values='normalized_time',
            fill_value=0
        )
        
        # Combine features
        features = pd.concat([
            accuracy_pivot.add_suffix('_accuracy'),
            time_pivot.add_suffix('_time')
        ], axis=1)
        
        self.feature_names = features.columns.tolist()
        
        return features
    
    def find_optimal_clusters(self, X: np.ndarray, max_clusters: int = 10) -> int:
        """
        Find optimal number of clusters using silhouette score
        
        Args:
            X: Feature matrix
            max_clusters: Maximum number of clusters to try
            
        Returns:
            Optimal number of clusters
        """
        n_samples = X.shape[0]
        max_clusters = min(max_clusters, n_samples - 1)
        
        scores = []
        for n in range(2, max_clusters + 1):
            clusterer = AgglomerativeClustering(
                n_clusters=n,
                linkage=self.linkage
            )
            labels = clusterer.fit_predict(X)
            score = silhouette_score(X, labels)
            scores.append((n, score))
            logger.debug(f"Silhouette score for {n} clusters: {score:.3f}")
        
        # Find the number of clusters with highest silhouette score
        optimal_n = max(scores, key=lambda x: x[1])[0]
        logger.info(f"Optimal number of clusters: {optimal_n}")
        
        return optimal_n
    
    def fit(self, performance_data: pd.DataFrame):
        """
        Fit the model on student performance data
        
        Args:
            performance_data: DataFrame with performance metrics
        """
        # Check minimum samples
        n_students = performance_data['student_id'].nunique()
        if n_students < self.min_samples:
            raise ValueError(f"Insufficient data: {n_students} students, minimum required: {self.min_samples}")
        
        # Prepare features
        features_df = self.prepare_features(performance_data)
        
        # Scale features
        X_scaled = self.scaler.fit_transform(features_df)
        
        # Apply PCA for dimensionality reduction
        X_pca = self.pca.fit_transform(X_scaled)
        logger.info(f"Reduced dimensions from {X_scaled.shape[1]} to {X_pca.shape[1]}")
        
        # Determine optimal clusters if not specified
        if self.n_clusters is None:
            self.n_clusters = self.find_optimal_clusters(X_pca)
        
        # Fit clustering model
        self.model = AgglomerativeClustering(
            n_clusters=self.n_clusters,
            linkage=self.linkage
        )
        
        # Get cluster labels
        self.labels_ = self.model.fit_predict(X_pca)
        
        # Store feature data for later use
        self.X_scaled_ = X_scaled
        self.X_pca_ = X_pca
        self.feature_df_ = features_df
        self.student_ids_ = features_df.index.tolist()
        
        # Calculate clustering quality metrics
        self.clustering_metrics_ = {
            "silhouette_score": silhouette_score(X_pca, self.labels_),
            "n_clusters": self.n_clusters,
            "n_samples": len(self.labels_)
        }
        
        self.is_fitted = True
        logger.info(f"Model fitted with {self.n_clusters} clusters")
    
    def identify_weaknesses(self, performance_data: pd.DataFrame) -> List[Dict[str, Any]]:
        """
        Identify weakness patterns in the data
        
        Args:
            performance_data: DataFrame with performance metrics
            
        Returns:
            List of weakness patterns with details
        """
        if not self.is_fitted:
            self.fit(performance_data)
        
        patterns = []
        
        # Analyze each cluster
        for cluster_id in range(self.n_clusters):
            # Get students in this cluster
            cluster_mask = self.labels_ == cluster_id
            cluster_students = np.array(self.student_ids_)[cluster_mask]
            
            if len(cluster_students) == 0:
                continue
            
            # Get feature values for this cluster
            cluster_features = self.X_scaled_[cluster_mask]
            
            # Calculate mean features for the cluster
            cluster_mean = cluster_features.mean(axis=0)
            
            # Find features that are significantly below average
            overall_mean = self.X_scaled_.mean(axis=0)
            overall_std = self.X_scaled_.std(axis=0)
            
            # Z-score of cluster mean relative to overall
            z_scores = (cluster_mean - overall_mean) / (overall_std + 1e-8)
            
            # Identify weak features (z-score < -0.5)
            weak_indices = np.where(z_scores < -0.5)[0]
            
            if len(weak_indices) == 0:
                continue
            
            # Extract weak course ideas
            weak_features = []
            weak_course_ideas = set()
            
            for idx in weak_indices:
                feature_name = self.feature_names[idx]
                feature_type = 'accuracy' if '_accuracy' in feature_name else 'time'
                course_idea_id = feature_name.replace('_accuracy', '').replace('_time', '')
                
                weak_course_ideas.add(course_idea_id)
                
                weak_features.append({
                    'course_idea_id': course_idea_id,
                    'course_idea_name': self._get_course_idea_name(performance_data, course_idea_id),
                    'feature_type': feature_type,
                    'weakness_score': float(z_scores[idx])
                })
            
            # Calculate severity (1-10 scale)
            avg_weakness_score = np.mean([f['weakness_score'] for f in weak_features])
            severity = min(10, max(1, int(abs(avg_weakness_score) * 3)))
            
            # Generate pattern ID
            pattern_id = f"wp-{cluster_id}-{uuid.uuid4().hex[:8]}"
            
            # Create pattern description
            course_names = [f['course_idea_name'] for f in weak_features[:2]]  # Top 2
            description = f"Group of {len(cluster_students)} students showing "
            
            if severity >= 7:
                description += "severe difficulties"
            elif severity >= 4:
                description += "moderate difficulties"
            else:
                description += "mild difficulties"
            
            description += f" with the concepts: {', '.join(course_names)}"
            
            # Generate recommendations
            recommendations = self._generate_recommendations(weak_features, severity)
            
            pattern = {
                'pattern_id': pattern_id,
                'cluster': int(cluster_id),
                'student_ids': cluster_students.tolist(),
                'student_count': len(cluster_students),
                'weak_course_ideas': list(weak_course_ideas),
                'weak_features': weak_features,
                'severity': severity,
                'description': description,
                'recommendations': recommendations,
                'flagged': severity >= 7  # Flag high severity patterns
            }
            
            patterns.append(pattern)
        
        # Sort by severity (descending)
        patterns.sort(key=lambda x: x['severity'], reverse=True)
        
        return patterns
    
    def _get_course_idea_name(self, performance_data: pd.DataFrame, course_idea_id: str) -> str:
        """Get course idea name from ID"""
        matches = performance_data[performance_data['course_idea_id'] == course_idea_id]['course_idea_name']
        return matches.iloc[0] if not matches.empty else f"Course Idea {course_idea_id}"
    
    def _generate_recommendations(self, weak_features: List[Dict], severity: int) -> List[str]:
        """Generate recommendations based on weakness patterns"""
        recommendations = []
        
        # Group by feature type
        accuracy_issues = [f for f in weak_features if f['feature_type'] == 'accuracy']
        time_issues = [f for f in weak_features if f['feature_type'] == 'time']
        
        if accuracy_issues:
            recommendations.append("Review these concepts in upcoming classes with additional examples")
            recommendations.append("Assign additional practice exercises for these specific areas")
            
            if severity >= 7:
                recommendations.append("Consider one-on-one tutoring sessions for struggling students")
        
        if time_issues:
            recommendations.append("Focus on building fluency and speed through timed practice")
            recommendations.append("Break down complex procedures into smaller, manageable steps")
        
        # General recommendations
        recommendations.append("Form study groups focusing on these specific concepts")
        
        if len(weak_features) > 3:
            recommendations.append("Consider reviewing prerequisite concepts before advancing")
        
        return recommendations
    
    def update(self, new_performance_data: pd.DataFrame):
        """
        Update model with new data (incremental learning)
        
        Args:
            new_performance_data: New performance data
        """
        # For hierarchical clustering, we need to refit on combined data
        # In a production system, you might want to use online clustering methods
        
        if not self.is_fitted:
            self.fit(new_performance_data)
            return
        
        # Combine with existing data (simplified approach)
        # In production, you'd want to store and manage historical data more efficiently
        logger.info("Updating model with new data (refitting on combined dataset)")
        
        # Refit on new data
        self.fit(new_performance_data)
    
    def predict_cluster(self, student_features: Dict[str, float]) -> int:
        """
        Predict which cluster a new student belongs to
        
        Args:
            student_features: Dictionary of feature values
            
        Returns:
            Cluster ID
        """
        if not self.is_fitted:
            raise ValueError("Model must be fitted before prediction")
        
        # Convert to feature vector
        feature_vector = np.zeros(len(self.feature_names))
        for i, feature_name in enumerate(self.feature_names):
            if feature_name in student_features:
                feature_vector[i] = student_features[feature_name]
            else:
                # Use mean value for missing features
                feature_vector[i] = self.X_scaled_[:, i].mean()
        
        # Scale and transform
        X_scaled = self.scaler.transform(feature_vector.reshape(1, -1))
        X_pca = self.pca.transform(X_scaled)
        
        # Find nearest cluster centroid
        centroids = []
        for cluster_id in range(self.n_clusters):
            cluster_mask = self.labels_ == cluster_id
            if cluster_mask.any():
                centroid = self.X_pca_[cluster_mask].mean(axis=0)
                centroids.append(centroid)
            else:
                centroids.append(np.zeros(self.X_pca_.shape[1]))
        
        # Calculate distances to centroids
        distances = [np.linalg.norm(X_pca[0] - centroid) for centroid in centroids]
        
        return int(np.argmin(distances))
    
    def save_model(self, tenant_id: str, version: str):
        """
        Save model to MinIO
        
        Args:
            tenant_id: Tenant ID
            version: Model version
        """
        if not self.is_fitted:
            raise ValueError("Model must be fitted before saving")
        
        # Prepare model data
        model_data = {
            'model': self.model,
            'scaler': self.scaler,
            'pca': self.pca,
            'n_clusters': self.n_clusters,
            'linkage': self.linkage,
            'feature_names': self.feature_names,
            'labels': self.labels_,
            'X_scaled': self.X_scaled_,
            'X_pca': self.X_pca_,
            'student_ids': self.student_ids_
        }
        
        # Save to MinIO
        path = self.minio_client.save_model(
            model_data,
            model_type='weakness_identifier',
            version=version,
            tenant_id=tenant_id
        )
        
        logger.info(f"Model saved to {path}")
    
    def load_model(self, tenant_id: str, version: Optional[str] = None):
        """
        Load model from MinIO
        
        Args:
            tenant_id: Tenant ID
            version: Model version (None for latest)
        """
        # Get latest version if not specified
        if version is None:
            latest = self.minio_client.get_latest_model('weakness_identifier', tenant_id)
            if not latest:
                raise ValueError(f"No models found for tenant {tenant_id}")
            version = latest['version']
        
        # Load model
        model_data = self.minio_client.load_model(
            model_type='weakness_identifier',
            version=version,
            tenant_id=tenant_id
        )
        
        # Restore model state
        self.model = model_data['model']
        self.scaler = model_data['scaler']
        self.pca = model_data['pca']
        self.n_clusters = model_data['n_clusters']
        self.linkage = model_data['linkage']
        self.feature_names = model_data['feature_names']
        self.labels_ = model_data['labels']
        self.X_scaled_ = model_data['X_scaled']
        self.X_pca_ = model_data['X_pca']
        self.student_ids_ = model_data['student_ids']
        self.is_fitted = True
        
        logger.info(f"Model loaded from version {version}")


# Export the model
__all__ = ["StudentWeaknessIdentifier"]
