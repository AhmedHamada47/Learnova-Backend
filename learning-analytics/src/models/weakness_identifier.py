import numpy as np
import pandas as pd
from sklearn.cluster import AgglomerativeClustering
from sklearn.mixture import GaussianMixture
from sklearn.preprocessing import StandardScaler
from sklearn.decomposition import PCA
from sklearn.metrics import silhouette_score
import uuid
from loguru import logger

class StudentWeaknessIdentifier:
    """Student Weakness Identifier model implementation with incremental learning support"""
    
    def __init__(self, n_clusters=3, linkage='ward', min_samples=5):
        """
        Initialize the model
        
        Args:
            n_clusters: Number of clusters to form
            linkage: Linkage criterion for hierarchical clustering
            min_samples: Minimum samples needed for a concept to be included
        """
        self.n_clusters = n_clusters
        self.linkage = linkage
        self.min_samples = min_samples
        self.scaler = StandardScaler()
        self.pca = None
        self.clustering = None
        self.feature_columns = None
        self.cluster_stats = None
        self.last_fit_time = None
        self.sample_count = 0
        self.needs_refit = True
        self.flagged_patterns = set()  # Set of flagged pattern IDs
        
    def fit(self, performance_data, refit=True):
        """
        Fit the model to student performance data
        
        Args:
            performance_data: DataFrame with columns:
                - student_id
                - course_idea_id
                - course_idea_name
                - correct_answers
                - total_answers
                - avg_time_taken
            refit: Whether to refit the model completely (vs. incremental update)
        
        Returns:
            self
        """
        # Calculate features
        logger.info(f"Preparing features for model training, refit={refit}")
        features = self._prepare_features(performance_data)
        
        if features.empty:
            logger.warning("Not enough data for model training")
            return self
            
        # Store feature columns for future use
        self.feature_columns = features.columns.tolist()
        
        # Track data size
        new_sample_count = features.shape[0]
        
        # Incremental learning logic
        if not refit and self.clustering is not None and self.sample_count > 0:
            # If we've already seen a lot more data, or it's been a while, do a full refit
            if new_sample_count > self.sample_count * 0.25:
                logger.info(f"Sample count increased significantly, triggering full refit. Previous: {self.sample_count}, New: {new_sample_count}")
                refit = True
        
        # Update sample count for future reference
        self.sample_count = max(self.sample_count, new_sample_count)
        
        # Scale features
        logger.info("Scaling features")
        scaled_features = self.scaler.fit_transform(features.fillna(0))
        
        # Apply PCA for dimensionality reduction if we have many features
        if scaled_features.shape[1] > 10:
            logger.info("Applying PCA for dimensionality reduction")
            self.pca = PCA(n_components=min(scaled_features.shape[1], 10))
            reduced_features = self.pca.fit_transform(scaled_features)
        else:
            reduced_features = scaled_features
            self.pca = None
        
        # If refit or no existing model, find optimal clusters and fit from scratch
        if refit or self.clustering is None:
            # Try different numbers of clusters to find the best
            logger.info("Finding optimal number of clusters")
            best_n_clusters = self._find_optimal_clusters(reduced_features)
            logger.info(f"Optimal number of clusters: {best_n_clusters}")
            
            # Apply clustering with optimal parameters
            logger.info("Applying hierarchical clustering")
            self.clustering = AgglomerativeClustering(
                n_clusters=best_n_clusters,
                linkage=self.linkage
            )
            clusters = self.clustering.fit_predict(reduced_features)
        else:
            # Use existing model for prediction (incremental learning)
            logger.info("Using existing model for prediction (incremental learning)")
            clusters = self.clustering.fit_predict(reduced_features)
        
        # Calculate cluster statistics
        logger.info("Calculating cluster statistics")
        self.cluster_stats = self._calculate_cluster_stats(features, clusters)
        
        # Track fitting time
        import time
        self.last_fit_time = time.time()
        self.needs_refit = False
        
        return self
    
    def update(self, new_data):
        """
        Update the model with new data (incremental learning)
        
        Args:
            new_data: DataFrame with new performance data
            
        Returns:
            self
        """
        logger.info(f"Updating model with {len(new_data)} new data points")
        
        # If we don't have a model yet, just do a full fit
        if self.clustering is None:
            return self.fit(new_data)
        
        # Otherwise, update incrementally
        return self.fit(new_data, refit=False)
    
    def identify_weaknesses(self, performance_data):
        """
        Identify weakness patterns in performance data
        
        Args:
            performance_data: DataFrame with columns as in fit()
        
        Returns:
            List of weakness patterns
        """
        if self.clustering is None:
            logger.warning("Model not trained yet. Fitting with current data.")
            self.fit(performance_data)
        
        # Prepare features
        features = self._prepare_features(performance_data)
        
        if features.empty:
            return []
        
        # Scale features
        scaled_features = self.scaler.transform(features.fillna(0))
        
        # Apply PCA if used in training
        if self.pca is not None:
            reduced_features = self.pca.transform(scaled_features)
        else:
            reduced_features = scaled_features
        
        # Predict clusters
        clusters = self.clustering.fit_predict(reduced_features)
        
        # Add cluster assignments
        features_with_clusters = features.copy()
        features_with_clusters['cluster'] = clusters
        
        # Generate weakness patterns
        weakness_patterns = self._generate_weakness_patterns(features_with_clusters, performance_data)
        
        return weakness_patterns
    
    def flag_pattern(self, pattern_id, reason=None):
        """
        Flag a pattern for review/special processing
        
        Args:
            pattern_id: The ID of the pattern to flag
            reason: Optional reason for flagging
            
        Returns:
            True if successful
        """
        self.flagged_patterns.add(pattern_id)
        logger.info(f"Flagged pattern {pattern_id} for reason: {reason}")
        
        # After flagging, mark that we need to refit the model
        self.needs_refit = True
        
        return True
    
    def unflag_pattern(self, pattern_id):
        """Remove a flag from a pattern"""
        if pattern_id in self.flagged_patterns:
            self.flagged_patterns.remove(pattern_id)
            logger.info(f"Unflagged pattern {pattern_id}")
            return True
        return False
    
    def get_flagged_patterns(self):
        """Get all flagged patterns"""
        return list(self.flagged_patterns)
    
    def _prepare_features(self, performance_data):
        """
        Prepare features from performance data
        
        Args:
            performance_data: DataFrame with performance data
        
        Returns:
            Features DataFrame with students as rows and course_ideas as columns
        """
        # Calculate derived metrics
        df = performance_data.copy()
        df['accuracy'] = df['correct_answers'] / df['total_answers']
        
        # Handle normalized time with fallback
        try:
            df['normalized_time'] = df['avg_time_taken'] / df.groupby('course_idea_id')['avg_time_taken'].transform('mean')
        except:
            logger.warning("Could not calculate normalized_time, using fallback")
            df['normalized_time'] = df['avg_time_taken'].fillna(1)
        
        # Pivot to create student-course_idea matrix
        pivot_accuracy = df.pivot_table(
            index='student_id', 
            columns='course_idea_id', 
            values='accuracy',
            fill_value=0
        )
        
        pivot_time = df.pivot_table(
            index='student_id', 
            columns='course_idea_id', 
            values='normalized_time',
            fill_value=1
        )
        
        # Combine features
        features = pd.concat([
            pivot_accuracy.add_prefix('accuracy_'),
            pivot_time.add_prefix('time_')
        ], axis=1)
        
        # Only keep course_ideas with sufficient data
        col_counts = (features != 0).sum()
        valid_cols = col_counts[col_counts >= self.min_samples].index
        features = features[valid_cols]
        
        return features
    
    def _find_optimal_clusters(self, features, max_clusters=10):
        """
        Find the optimal number of clusters using silhouette score
        
        Args:
            features: Scaled features array
            max_clusters: Maximum number of clusters to try
        
        Returns:
            Optimal number of clusters
        """
        # Limit to the number of samples
        max_possible = min(max_clusters, features.shape[0] - 1)
        
        if max_possible <= 2:
            return 2
        
        # Try different numbers of clusters
        silhouette_scores = []
        for n_clusters in range(2, max_possible + 1):
            clustering = AgglomerativeClustering(n_clusters=n_clusters, linkage=self.linkage)
            cluster_labels = clustering.fit_predict(features)
            
            # Calculate silhouette score if we have more than one cluster
            if len(np.unique(cluster_labels)) > 1:
                score = silhouette_score(features, cluster_labels)
                silhouette_scores.append((n_clusters, score))
        
        if not silhouette_scores:
            return 2
        
        # Find the best number of clusters
        best_n_clusters = max(silhouette_scores, key=lambda x: x[1])[0]
        return best_n_clusters
    
    def _calculate_cluster_stats(self, features, clusters):
        """
        Calculate statistics for each cluster
        
        Args:
            features: Features DataFrame
            clusters: Cluster assignments
        
        Returns:
            Dictionary with cluster statistics
        """
        # Add cluster assignments to features
        features_with_clusters = features.copy()
        features_with_clusters['cluster'] = clusters
        
        # Calculate statistics for each cluster
        cluster_stats = {}
        for cluster in np.unique(clusters):
            cluster_df = features_with_clusters[features_with_clusters['cluster'] == cluster]
            
            # Calculate mean and std for each feature
            means = cluster_df.drop('cluster', axis=1).mean()
            stds = cluster_df.drop('cluster', axis=1).std().fillna(0)
            
            cluster_stats[cluster] = {
                'size': len(cluster_df),
                'means': means.to_dict(),
                'stds': stds.to_dict()
            }
        
        return cluster_stats
    
    def _generate_weakness_patterns(self, features_with_clusters, performance_data):
        """
        Generate weakness patterns from clustered features
        
        Args:
            features_with_clusters: Features DataFrame with cluster assignments
            performance_data: Original performance data
        
        Returns:
            List of weakness patterns
        """
        # Get unique student-course_idea mappings
        student_course_ideas = performance_data[['student_id', 'course_idea_id', 'course_idea_name']].drop_duplicates()
        
        # Create lookup from course_idea_id to name
        course_idea_names = dict(zip(student_course_ideas['course_idea_id'], student_course_ideas['course_idea_name']))
        
        # Calculate global average performance
        global_means = features_with_clusters.drop('cluster', axis=1).mean()
        
        # Initialize results
        weakness_patterns = []
        
        # For each cluster
        for cluster in features_with_clusters['cluster'].unique():
            # Get students in this cluster
            cluster_df = features_with_clusters[features_with_clusters['cluster'] == cluster]
            student_ids = cluster_df.index.tolist()
            
            if len(student_ids) < 2:
                continue
            
            # Calculate cluster means
            cluster_means = cluster_df.drop('cluster', axis=1).mean()
            
            # Calculate relative weakness (negative values indicate worse than average)
            relative_weakness = cluster_means - global_means
            
            # Sort by weakness
            weakness_sorted = relative_weakness.sort_values()
            
            # Get top 3 weakest course ideas
            top_weaknesses = weakness_sorted.head(3)
            
            # Only consider actual weaknesses (below average)
            top_weaknesses = top_weaknesses[top_weaknesses < 0]
            
            if top_weaknesses.empty:
                continue
            
            # Extract course idea IDs and feature types
            weak_course_ideas = []
            weak_features = []
            for col in top_weaknesses.index:
                feature_type, course_idea_id = col.split('_', 1)
                if course_idea_id not in weak_course_ideas:
                    weak_course_ideas.append(course_idea_id)
                    weak_features.append({
                        'course_idea_id': course_idea_id,
                        'course_idea_name': course_idea_names.get(course_idea_id, "Unknown"),
                        'feature_type': feature_type,
                        'weakness_score': float(top_weaknesses[col])
                    })
            
            # Calculate severity (1-10 scale based on how far below average)
            max_weakness = abs(top_weaknesses.min())
            severity = min(10, int(max_weakness * 10) + 1)
            
            # Generate pattern ID
            pattern_id = f"wp-{cluster}-{uuid.uuid4().hex[:8]}"
            
            # Create weakness pattern
            pattern = {
                'pattern_id': pattern_id,
                'cluster': int(cluster),
                'student_ids': student_ids,
                'student_count': len(student_ids),
                'weak_course_ideas': weak_course_ideas,
                'weak_features': weak_features,
                'severity': severity,
                'description': self._generate_pattern_description(weak_features, len(student_ids), severity),
                'recommendations': self._generate_recommendations(weak_features, severity),
                'flagged': pattern_id in self.flagged_patterns
            }
            
            weakness_patterns.append(pattern)
        
        return weakness_patterns
    
    def _generate_pattern_description(self, weak_features, student_count, severity):
        """
        Generate a human-readable description of the weakness pattern
        
        Args:
            weak_features: List of weak features
            student_count: Number of students in the cluster
            severity: Severity score (1-10)
        
        Returns:
            Description string
        """
        # Get the names of the weak course ideas
        course_idea_names = [f['course_idea_name'] for f in weak_features]
        
        # Determine severity description
        if severity >= 8:
            severity_desc = "significant difficulties"
        elif severity >= 5:
            severity_desc = "moderate difficulties"
        else:
            severity_desc = "slight difficulties"
        
        # Generate description
        if len(course_idea_names) == 1:
            description = f"Group of {student_count} students showing {severity_desc} with the concept: {course_idea_names[0]}"
        elif len(course_idea_names) == 2:
            description = f"Group of {student_count} students showing {severity_desc} with the concepts: {course_idea_names[0]} and {course_idea_names[1]}"
        else:
            main_concepts = ", ".join(course_idea_names[:-1])
            description = f"Group of {student_count} students showing {severity_desc} with the concepts: {main_concepts}, and {course_idea_names[-1]}"
        
        return description
    
    def _generate_recommendations(self, weak_features, severity):
        """
        Generate recommendations based on weak features
        
        Args:
            weak_features: List of weak features
            severity: Severity score (1-10)
        
        Returns:
            List of recommendations
        """
        recommendations = []
        
        # Basic recommendations for all patterns
        recommendations.append("Provide targeted supplementary materials for these specific concepts")
        
        # Add severity-based recommendations
        if severity >= 8:
            recommendations.append("Consider organizing small group remedial sessions focused on these concepts")
            recommendations.append("Develop custom exercises to address these specific knowledge gaps")
            recommendations.append("Consider individually tutoring students in this group")
        elif severity >= 5:
            recommendations.append("Review these concepts in upcoming classes with additional examples")
            recommendations.append("Assign additional practice exercises for these specific areas")
            recommendations.append("Form study groups focusing on these specific concepts")
        else:
            recommendations.append("Provide optional review materials for these concepts")
            recommendations.append("Consider mentioning these concepts briefly in future classes")
        
        # Add feature-type specific recommendations
        accuracy_issues = any(f['feature_type'] == 'accuracy' for f in weak_features)
        time_issues = any(f['feature_type'] == 'time' for f in weak_features)
        
        if accuracy_issues and time_issues:
            recommendations.append("Focus on both concept understanding and procedure efficiency")
        elif accuracy_issues:
            recommendations.append("Focus on improving fundamental understanding of these concepts")
        elif time_issues:
            recommendations.append("Focus on improving efficiency and familiarity with these concepts")
        
        return recommendations
