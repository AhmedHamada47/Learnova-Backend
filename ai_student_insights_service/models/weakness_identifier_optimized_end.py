    # Keep original interface methods for compatibility
    def fit(self, performance_data: pd.DataFrame):
        """Compatibility method - calls optimized version"""
        return self.fit_optimized(performance_data)
    
    def identify_weaknesses(self, performance_data: pd.DataFrame) -> List[Dict[str, Any]]:
        """Compatibility method - calls optimized version"""
        return self.identify_weaknesses_fast(performance_data)
    
    def save_model(self, tenant_id: str, version: str):
        """Save optimized model to MinIO"""
        if not self.is_fitted:
            raise ValueError("Model must be fitted before saving")
        
        # Prepare optimized model data (reduced size)
        model_data = {
            'model_type': 'optimized_weakness_identifier',
            'model': self.model,
            'scaler': self.scaler,
            'pca': self.pca,
            'n_clusters': self.n_clusters,
            'linkage': self.linkage,
            'feature_names': self.feature_names,
            'labels': self.labels_,
            'clustering_metrics': self.clustering_metrics_,
            'use_fast_clustering': self.use_fast_clustering,
            'student_count': len(self.student_ids_),
            'timestamp': datetime.now().isoformat()
        }
        
        # Don't save large arrays to reduce storage size
        # X_scaled_ and X_pca_ can be regenerated if needed
        
        # Save to MinIO
        path = self.minio_client.save_model(
            model_data,
            model_type='weakness_identifier',
            version=version,
            tenant_id=tenant_id
        )
        
        logger.info(f"Optimized model saved to {path}")
    
    def load_model(self, tenant_id: str, version: Optional[str] = None):
        """Load optimized model from MinIO"""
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
        self.linkage = model_data.get('linkage', 'ward')
        self.feature_names = model_data['feature_names']
        self.labels_ = model_data['labels']
        self.clustering_metrics_ = model_data.get('clustering_metrics', {})
        self.use_fast_clustering = model_data.get('use_fast_clustering', True)
        self.is_fitted = True
        
        logger.info(f"Optimized model loaded from version {version}")


# Export the optimized model
__all__ = ["OptimizedWeaknessIdentifier"]
