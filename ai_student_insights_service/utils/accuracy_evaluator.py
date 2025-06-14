"""
Accuracy Matrix Evaluator

Simple implementation of accuracy matrices for ML models in GP-ESS system.
"""

import numpy as np
import pandas as pd
from sklearn.metrics import (
    confusion_matrix, classification_report, accuracy_score,
    precision_score, recall_score, f1_score,
    mean_squared_error, r2_score, mean_absolute_error,
    silhouette_score, calinski_harabasz_score, davies_bouldin_score
)
from sklearn.model_selection import train_test_split, cross_val_score
from typing import Dict, List, Any, Optional, Tuple
from loguru import logger
import json
from datetime import datetime

from services.neo4j_client import Neo4jClient


class AccuracyEvaluator:
    """
    Simple accuracy matrix calculator for all ML models
    """
    
    def __init__(self, neo4j_client: Optional[Neo4jClient] = None):
        self.neo4j_client = neo4j_client
    
    def evaluate_weakness_identifier(self, model, performance_data: pd.DataFrame) -> Dict[str, Any]:
        """
        Evaluate WeaknessIdentifier model performance
        
        Args:
            model: Trained WeaknessIdentifier model
            performance_data: Student performance data
            
        Returns:
            Dictionary with accuracy metrics
        """
        try:
            if not model.is_fitted:
                return {
                    "error": "Model not fitted",
                    "clustering_metrics": {},
                    "pattern_detection": {},
                    "overall_score": 0.0
                }
            
            # Clustering quality metrics
            clustering_metrics = {
                "silhouette_score": float(silhouette_score(model.X_pca_, model.labels_)),
                "calinski_harabasz_score": float(calinski_harabasz_score(model.X_pca_, model.labels_)),
                "davies_bouldin_score": float(davies_bouldin_score(model.X_pca_, model.labels_)),
                "n_clusters": int(model.n_clusters),
                "n_samples": len(model.labels_)
            }
            
            # Pattern detection accuracy
            patterns = model.identify_weaknesses(performance_data)
            pattern_metrics = {
                "total_patterns": len(patterns),
                "critical_patterns": len([p for p in patterns if p['severity'] >= 7]),
                "moderate_patterns": len([p for p in patterns if 4 <= p['severity'] < 7]),
                "mild_patterns": len([p for p in patterns if p['severity'] < 4]),
                "avg_pattern_severity": np.mean([p['severity'] for p in patterns]) if patterns else 0,
                "total_students_analyzed": len(set().union(*[p['student_ids'] for p in patterns])) if patterns else 0
            }
            
            # Calculate overall accuracy score (0-1)
            silhouette = clustering_metrics["silhouette_score"]
            # Normalize silhouette score (-1,1) to (0,1)
            normalized_silhouette = (silhouette + 1) / 2
            
            overall_score = normalized_silhouette * 0.7 + (1 if pattern_metrics["total_patterns"] > 0 else 0) * 0.3
            
            return {
                "model_type": "weakness_identifier",
                "clustering_metrics": clustering_metrics,
                "pattern_detection": pattern_metrics,
                "overall_accuracy": float(overall_score),
                "evaluation_timestamp": datetime.now().isoformat(),
                "status": "success"
            }
            
        except Exception as e:
            logger.error(f"Error evaluating weakness identifier: {str(e)}")
            return {
                "error": str(e),
                "model_type": "weakness_identifier",
                "overall_accuracy": 0.0,
                "status": "error"
            }
    
    def evaluate_student_profiler(self, model, performance_data: pd.DataFrame) -> Dict[str, Any]:
        """
        Evaluate StudentProfiler model performance
        
        Args:
            model: Trained StudentProfiler model
            performance_data: Student performance data
            
        Returns:
            Dictionary with accuracy metrics
        """
        try:
            if not model.is_fitted or len(model.student_profiles) == 0:
                return {
                    "error": "Model not fitted or no student profiles",
                    "profiling_metrics": {},
                    "overall_score": 0.0
                }
            
            # Get student features for clustering evaluation
            student_features = []
            student_ids = []
            
            for student_id, profile in model.student_profiles.items():
                features = [
                    profile['accuracy'],
                    profile['avg_time'] / 300,
                    profile['learning_velocity'],
                    profile['difficulty_performance']['easy'],
                    profile['difficulty_performance']['medium'],
                    profile['difficulty_performance']['hard'],
                    profile['consistency']
                ]
                student_features.append(features)
                student_ids.append(student_id)
            
            if len(student_features) < 5:
                return {
                    "error": "Insufficient student profiles for evaluation",
                    "profiling_metrics": {"n_profiles": len(student_features)},
                    "overall_score": 0.0
                }
            
            X = np.array(student_features)
            labels = [profile['cluster'] for profile in model.student_profiles.values()]
            
            # Clustering metrics
            clustering_metrics = {
                "silhouette_score": float(silhouette_score(X, labels)),
                "calinski_harabasz_score": float(calinski_harabasz_score(X, labels)),
                "davies_bouldin_score": float(davies_bouldin_score(X, labels)),
                "n_clusters": len(set(labels)),
                "n_students": len(student_ids)
            }
            
            # Profile quality metrics
            profile_metrics = {
                "total_profiles": len(model.student_profiles),
                "avg_accuracy": np.mean([p['accuracy'] for p in model.student_profiles.values()]),
                "avg_consistency": np.mean([p['consistency'] for p in model.student_profiles.values()]),
                "active_learners": len([p for p in model.student_profiles.values() if p['learning_velocity'] > 0.1]),
                "cluster_distribution": {str(i): labels.count(i) for i in set(labels)}
            }
            
            # Overall score
            silhouette = clustering_metrics["silhouette_score"]
            normalized_silhouette = (silhouette + 1) / 2
            profile_quality = profile_metrics["avg_consistency"]
            
            overall_score = normalized_silhouette * 0.6 + profile_quality * 0.4
            
            return {
                "model_type": "student_profiler",
                "clustering_metrics": clustering_metrics,
                "profile_metrics": profile_metrics,
                "overall_accuracy": float(overall_score),
                "evaluation_timestamp": datetime.now().isoformat(),
                "status": "success"
            }
            
        except Exception as e:
            logger.error(f"Error evaluating student profiler: {str(e)}")
            return {
                "error": str(e),
                "model_type": "student_profiler",
                "overall_accuracy": 0.0,
                "status": "error"
            }
    
    def evaluate_quiz_recommender(self, model, tenant_id: str) -> Dict[str, Any]:
        """
        Evaluate QuizRecommender model performance
        
        Args:
            model: Trained QuizRecommender model
            tenant_id: Tenant ID for validation data
            
        Returns:
            Dictionary with accuracy metrics
        """
        try:
            # Get recent recommendation data from Neo4j if available
            recommendation_metrics = self._get_recommendation_performance(tenant_id)
            
            # Question selection accuracy (mock evaluation for now)
            selection_metrics = {
                "avg_difficulty_alignment": 0.8,  # Mock: how well selected difficulty matches student level
                "question_diversity_score": 0.75,  # Mock: variety in question types
                "time_estimation_accuracy": 0.85,  # Mock: how accurate time estimates are
                "learning_objective_match": 0.9  # Mock: how well questions match objectives
            }
            
            # Recommendation system metrics
            system_metrics = {
                "recommendation_coverage": recommendation_metrics.get("total_students", 0),
                "avg_questions_per_quiz": recommendation_metrics.get("avg_questions", 5),
                "recommendation_success_rate": recommendation_metrics.get("success_rate", 0.0),
                "user_engagement_score": recommendation_metrics.get("engagement", 0.0)
            }
            
            # Calculate overall accuracy
            alignment_score = selection_metrics["avg_difficulty_alignment"]
            diversity_score = selection_metrics["question_diversity_score"] 
            success_rate = system_metrics["recommendation_success_rate"]
            
            overall_score = (alignment_score * 0.4 + diversity_score * 0.3 + success_rate * 0.3)
            
            return {
                "model_type": "quiz_recommender",
                "selection_metrics": selection_metrics,
                "system_metrics": system_metrics,
                "recommendation_metrics": recommendation_metrics,
                "overall_accuracy": float(overall_score),
                "evaluation_timestamp": datetime.now().isoformat(),
                "status": "success"
            }
            
        except Exception as e:
            logger.error(f"Error evaluating quiz recommender: {str(e)}")
            return {
                "error": str(e),
                "model_type": "quiz_recommender",
                "overall_accuracy": 0.0,
                "status": "error"
            }
    
    def _get_recommendation_performance(self, tenant_id: str) -> Dict[str, Any]:
        """Get recommendation performance from Neo4j"""
        try:
            if not self.neo4j_client:
                return {
                    "total_students": 0,
                    "avg_questions": 5,
                    "success_rate": 0.0,
                    "engagement": 0.0
                }
            
            with self.neo4j_client.driver.session() as session:
                # Get recommendation statistics
                query = """
                MATCH (qr:QuizRecommendation {tenant_id: $tenant_id})
                RETURN count(qr) as total_recommendations,
                       avg(size(qr.questions)) as avg_questions,
                       count(DISTINCT qr.student_id) as unique_students
                """
                
                result = session.run(query, {"tenant_id": tenant_id})
                record = result.single()
                
                if record:
                    total_recs = record["total_recommendations"] or 0
                    avg_questions = record["avg_questions"] or 5
                    unique_students = record["unique_students"] or 0
                    
                    # Mock success rate calculation (in real system, track actual completion)
                    success_rate = min(1.0, total_recs / max(1, unique_students * 5))  # Assume 5 recs per student is good
                    engagement = min(1.0, unique_students / 10)  # Mock engagement based on usage
                    
                    return {
                        "total_recommendations": total_recs,
                        "avg_questions": float(avg_questions),
                        "total_students": unique_students,
                        "success_rate": success_rate,
                        "engagement": engagement
                    }
                
        except Exception as e:
            logger.error(f"Error getting recommendation performance: {str(e)}")
        
        return {
            "total_students": 0,
            "avg_questions": 5,
            "success_rate": 0.0,
            "engagement": 0.0
        }
    
    def create_confusion_matrix(self, y_true: List, y_pred: List, labels: Optional[List] = None) -> Dict[str, Any]:
        """
        Create confusion matrix for classification tasks
        
        Args:
            y_true: True labels
            y_pred: Predicted labels
            labels: Optional label names
            
        Returns:
            Confusion matrix and classification metrics
        """
        try:
            cm = confusion_matrix(y_true, y_pred)
            
            # Classification metrics
            accuracy = accuracy_score(y_true, y_pred)
            precision = precision_score(y_true, y_pred, average='weighted', zero_division=0)
            recall = recall_score(y_true, y_pred, average='weighted', zero_division=0)
            f1 = f1_score(y_true, y_pred, average='weighted', zero_division=0)
            
            # Classification report
            report = classification_report(y_true, y_pred, output_dict=True, zero_division=0)
            
            return {
                "confusion_matrix": cm.tolist(),
                "accuracy": float(accuracy),
                "precision": float(precision),
                "recall": float(recall),
                "f1_score": float(f1),
                "classification_report": report,
                "labels": labels or list(set(y_true + y_pred))
            }
            
        except Exception as e:
            logger.error(f"Error creating confusion matrix: {str(e)}")
            return {"error": str(e)}
    
    def evaluate_regression_model(self, y_true: List, y_pred: List) -> Dict[str, Any]:
        """
        Evaluate regression model performance
        
        Args:
            y_true: True values
            y_pred: Predicted values
            
        Returns:
            Regression metrics
        """
        try:
            mse = mean_squared_error(y_true, y_pred)
            rmse = np.sqrt(mse)
            mae = mean_absolute_error(y_true, y_pred)
            r2 = r2_score(y_true, y_pred)
            
            return {
                "mse": float(mse),
                "rmse": float(rmse),
                "mae": float(mae),
                "r2_score": float(r2),
                "n_samples": len(y_true)
            }
            
        except Exception as e:
            logger.error(f"Error evaluating regression model: {str(e)}")
            return {"error": str(e)}
    
    def cross_validate_model(self, model, X, y, cv=5) -> Dict[str, Any]:
        """
        Perform cross-validation on a model
        
        Args:
            model: Scikit-learn model
            X: Features
            y: Target values
            cv: Number of cross-validation folds
            
        Returns:
            Cross-validation scores
        """
        try:
            scores = cross_val_score(model, X, y, cv=cv)
            
            return {
                "cv_scores": scores.tolist(),
                "mean_cv_score": float(scores.mean()),
                "std_cv_score": float(scores.std()),
                "n_folds": cv
            }
            
        except Exception as e:
            logger.error(f"Error in cross-validation: {str(e)}")
            return {"error": str(e)}


# Export the evaluator
__all__ = ["AccuracyEvaluator"]
