"""
MinIO Client Service for Model Storage
"""

from minio import Minio
from minio.error import S3Error
from loguru import logger
import io
import os
import joblib
import json
from typing import Any, Optional, Dict, List
from datetime import datetime
import time

from config.config import settings


class MinioClient:
    """Client for interacting with MinIO (S3-compatible) storage"""
    
    def __init__(self):
        """Initialize MinIO client"""
        self.client = None
        self.initialize_client()
        
    def initialize_client(self):
        """Initialize the MinIO client with retry logic"""
        max_retries = 5
        retry_delay = 5
        
        for attempt in range(max_retries):
            try:
                self.client = Minio(
                    settings.minio.endpoint,
                    access_key=settings.minio.access_key,
                    secret_key=settings.minio.secret_key,
                    secure=settings.minio.secure
                )
                
                # Ensure model bucket exists
                self.ensure_bucket_exists(settings.minio.bucket)
                
                logger.info(f"MinIO client initialized successfully, connected to {settings.minio.endpoint}")
                return
                
            except Exception as e:
                logger.error(f"Failed to initialize MinIO client. Attempt {attempt + 1}/{max_retries}: {str(e)}")
                if attempt < max_retries - 1:
                    time.sleep(retry_delay)
                else:
                    raise
    
    def ensure_bucket_exists(self, bucket_name: str):
        """Ensure that a bucket exists, create it if it doesn't"""
        try:
            if not self.client.bucket_exists(bucket_name):
                self.client.make_bucket(bucket_name)
                logger.info(f"Created bucket: {bucket_name}")
            else:
                logger.debug(f"Bucket already exists: {bucket_name}")
        except Exception as e:
            logger.error(f"Error ensuring bucket exists: {str(e)}")
            raise
    
    def save_object(self, bucket_name: str, object_name: str, data: Any, content_type: Optional[str] = None):
        """
        Save an object to MinIO
        
        Args:
            bucket_name: Name of the bucket
            object_name: Name/path of the object
            data: Data to save (bytes or file-like object)
            content_type: Optional content type
        """
        try:
            # If data is not bytes, convert it
            if not isinstance(data, bytes) and not hasattr(data, 'read'):
                data = str(data).encode('utf-8')
            
            # If data is bytes, wrap in BytesIO
            if isinstance(data, bytes):
                data = io.BytesIO(data)
            
            # Get size of data
            data.seek(0, os.SEEK_END)
            size = data.tell()
            data.seek(0)
            
            # Upload data
            result = self.client.put_object(
                bucket_name=bucket_name,
                object_name=object_name,
                data=data,
                length=size,
                content_type=content_type
            )
            
            logger.info(f"Saved object to MinIO: {result.object_name}")
            return result.object_name
            
        except S3Error as e:
            logger.error(f"S3 error saving object: {str(e)}")
            raise
        except Exception as e:
            logger.error(f"Error saving object to MinIO: {str(e)}")
            raise
    
    def load_object(self, bucket_name: str, object_name: str) -> io.BytesIO:
        """
        Load an object from MinIO
        
        Args:
            bucket_name: Name of the bucket
            object_name: Name/path of the object
            
        Returns:
            BytesIO object with the data
        """
        try:
            response = self.client.get_object(bucket_name, object_name)
            data = io.BytesIO(response.read())
            response.close()
            response.release_conn()
            return data
        except Exception as e:
            logger.error(f"Error loading object from MinIO: {str(e)}")
            raise
    
    def save_model(self, model: Any, model_type: str, version: str, tenant_id: str) -> str:
        """
        Save a ML model to MinIO with versioning
        
        Args:
            model: The model to save
            model_type: Type of model (e.g., 'weakness_identifier', 'quiz_recommender')
            version: Model version
            tenant_id: Tenant ID
            
        Returns:
            Object path in MinIO
        """
        try:
            # Create object path
            object_name = f"models/{model_type}/v{version}/{tenant_id}/model.pkl"
            
            # Save model using joblib
            with io.BytesIO() as f:
                joblib.dump(model, f)
                f.seek(0)
                self.save_object(settings.minio.bucket, object_name, f)
            
            # Save model metadata
            metadata = {
                "model_type": model_type,
                "version": version,
                "tenant_id": tenant_id,
                "created_at": datetime.now().isoformat(),
                "framework": "scikit-learn",
                "serialization": "joblib"
            }
            
            metadata_object = f"models/{model_type}/v{version}/{tenant_id}/metadata.json"
            self.save_object(
                settings.minio.bucket,
                metadata_object,
                json.dumps(metadata, indent=2).encode('utf-8'),
                content_type="application/json"
            )
            
            logger.info(f"Saved model to MinIO: {object_name}")
            return object_name
            
        except Exception as e:
            logger.error(f"Error saving model to MinIO: {str(e)}")
            raise
    
    def load_model(self, model_type: str, version: str, tenant_id: str) -> Any:
        """
        Load a ML model from MinIO
        
        Args:
            model_type: Type of model
            version: Model version
            tenant_id: Tenant ID
            
        Returns:
            The loaded model
        """
        try:
            object_name = f"models/{model_type}/v{version}/{tenant_id}/model.pkl"
            data = self.load_object(settings.minio.bucket, object_name)
            model = joblib.load(data)
            logger.info(f"Loaded model from MinIO: {object_name}")
            return model
        except Exception as e:
            logger.error(f"Error loading model from MinIO: {str(e)}")
            raise
    
    def list_objects(self, bucket_name: str, prefix: Optional[str] = None, recursive: bool = True) -> List[Any]:
        """
        List objects in a bucket
        
        Args:
            bucket_name: Name of the bucket
            prefix: Optional prefix filter
            recursive: Whether to list recursively
            
        Returns:
            List of object info
        """
        try:
            objects = self.client.list_objects(
                bucket_name, prefix=prefix, recursive=recursive
            )
            return list(objects)
        except Exception as e:
            logger.error(f"Error listing objects in MinIO: {str(e)}")
            raise
    
    def get_latest_model(self, model_type: str, tenant_id: str) -> Optional[Dict[str, str]]:
        """
        Get the latest model version for a specific type and tenant
        
        Args:
            model_type: Type of model
            tenant_id: Tenant ID
            
        Returns:
            Dict with version and path, or None if no models found
        """
        try:
            prefix = f"models/{model_type}/"
            objects = self.list_objects(settings.minio.bucket, prefix=prefix)
            
            # Filter objects for this tenant
            tenant_models = []
            for obj in objects:
                if f"/{tenant_id}/" in obj.object_name and obj.object_name.endswith("/model.pkl"):
                    # Extract version from path
                    parts = obj.object_name.split('/')
                    if len(parts) >= 4 and parts[2].startswith('v'):
                        version = parts[2][1:]  # Remove 'v' prefix
                        tenant_models.append({
                            'version': version,
                            'path': obj.object_name,
                            'last_modified': obj.last_modified
                        })
            
            if not tenant_models:
                return None
            
            # Sort by version (assuming semantic versioning)
            tenant_models.sort(key=lambda x: x['version'], reverse=True)
            latest = tenant_models[0]
            
            return {
                'version': latest['version'],
                'path': latest['path'],
                'last_modified': latest['last_modified'].isoformat()
            }
            
        except Exception as e:
            logger.error(f"Error getting latest model from MinIO: {str(e)}")
            return None
    
    def list_model_versions(self, model_type: str, tenant_id: str) -> List[Dict[str, str]]:
        """
        List all available versions of a model for a tenant
        
        Args:
            model_type: Type of model
            tenant_id: Tenant ID
            
        Returns:
            List of version info
        """
        try:
            prefix = f"models/{model_type}/"
            objects = self.list_objects(settings.minio.bucket, prefix=prefix)
            
            versions = []
            for obj in objects:
                if f"/{tenant_id}/" in obj.object_name and obj.object_name.endswith("/metadata.json"):
                    # Load metadata
                    metadata_data = self.load_object(settings.minio.bucket, obj.object_name)
                    metadata = json.loads(metadata_data.read().decode('utf-8'))
                    
                    versions.append({
                        'version': metadata['version'],
                        'created_at': metadata['created_at'],
                        'model_type': metadata['model_type'],
                        'path': obj.object_name.replace('metadata.json', 'model.pkl')
                    })
            
            # Sort by version
            versions.sort(key=lambda x: x['version'], reverse=True)
            return versions
            
        except Exception as e:
            logger.error(f"Error listing model versions: {str(e)}")
            return []
    
    def delete_model(self, model_type: str, version: str, tenant_id: str) -> bool:
        """Delete a model and its metadata"""
        try:
            # Delete model file
            model_path = f"models/{model_type}/v{version}/{tenant_id}/model.pkl"
            self.client.remove_object(settings.minio.bucket, model_path)
            
            # Delete metadata file
            metadata_path = f"models/{model_type}/v{version}/{tenant_id}/metadata.json"
            self.client.remove_object(settings.minio.bucket, metadata_path)
            
            logger.info(f"Deleted model {model_type} v{version} for tenant {tenant_id}")
            return True
            
        except Exception as e:
            logger.error(f"Error deleting model: {str(e)}")
            return False
    
    def save_training_data(self, data: bytes, data_type: str, tenant_id: str, timestamp: Optional[str] = None) -> str:
        """Save training data snapshot"""
        try:
            if not timestamp:
                timestamp = datetime.now().strftime("%Y%m%d_%H%M%S")
            
            object_name = f"training_data/{data_type}/{tenant_id}/{timestamp}.pkl"
            self.save_object(settings.minio.bucket, object_name, data)
            
            return object_name
            
        except Exception as e:
            logger.error(f"Error saving training data: {str(e)}")
            raise


# Export the MinIO client
__all__ = ["MinioClient"]
