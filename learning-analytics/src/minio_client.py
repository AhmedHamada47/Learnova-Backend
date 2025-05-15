from minio import Minio
from minio.error import S3Error
from loguru import logger
import io
import config
import os
import joblib
import urllib.parse

class MinioClient:
    """Client for interacting with MinIO (S3-compatible) storage"""
    
    def __init__(self):
        """Initialize MinIO client"""
        self.client = None
        self.initialize_client()
        
    def initialize_client(self):
        """Initialize the MinIO client"""
        try:
            # Parse the endpoint URL to extract host, port, and set secure flag
            endpoint_url = config.MINIO_ENDPOINT
            
            # Remove protocol if present
            if endpoint_url.startswith('http://'):
                endpoint_url = endpoint_url[7:]
                secure = False
            elif endpoint_url.startswith('https://'):
                endpoint_url = endpoint_url[8:]
                secure = True
            else:
                secure = config.MINIO_USE_SSL
            
            # Remove any trailing slash
            endpoint_url = endpoint_url.rstrip('/')
            
            # Extract host and port, defaulting to config port if not in URL
            if ':' in endpoint_url:
                host, port = endpoint_url.split(':', 1)
                port = int(port)
            else:
                host = endpoint_url
                port = config.MINIO_PORT
            
            logger.info(f"Connecting to MinIO at {host}:{port} (secure={secure})")
            
            self.client = Minio(
                f"{host}:{port}",
                access_key=config.MINIO_ACCESS_KEY,
                secret_key=config.MINIO_SECRET_KEY,
                secure=secure
            )
            
            # Ensure bucket exists
            self.ensure_bucket_exists(config.MINIO_MODEL_BUCKET)
            
            logger.info(f"MinIO client initialized successfully, connected to {host}:{port}")
        except Exception as e:
            logger.error(f"Failed to initialize MinIO client: {str(e)}")
            raise
    
    def ensure_bucket_exists(self, bucket_name):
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
    
    def save_object(self, bucket_name, object_name, data, content_type=None):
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
    
    def load_object(self, bucket_name, object_name):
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
    
    def save_model(self, model, bucket_name, object_name):
        """
        Save a ML model to MinIO
        
        Args:
            model: The model to save
            bucket_name: Name of the bucket
            object_name: Name/path of the object
        """
        try:
            with io.BytesIO() as f:
                joblib.dump(model, f)
                f.seek(0)
                self.save_object(bucket_name, object_name, f)
                logger.info(f"Saved model to MinIO: {object_name}")
                return object_name
        except Exception as e:
            logger.error(f"Error saving model to MinIO: {str(e)}")
            raise
    
    def load_model(self, bucket_name, object_name):
        """
        Load a ML model from MinIO
        
        Args:
            bucket_name: Name of the bucket
            object_name: Name/path of the object
            
        Returns:
            The loaded model
        """
        try:
            data = self.load_object(bucket_name, object_name)
            model = joblib.load(data)
            logger.info(f"Loaded model from MinIO: {object_name}")
            return model
        except Exception as e:
            logger.error(f"Error loading model from MinIO: {str(e)}")
            raise
    
    def list_objects(self, bucket_name, prefix=None, recursive=True):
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
    
    def get_latest_model(self, bucket_name, prefix):
        """
        Get the latest model from MinIO
        
        Args:
            bucket_name: Name of the bucket
            prefix: Prefix to filter objects
            
        Returns:
            The latest model object name, or None if no models found
        """
        try:
            objects = self.list_objects(bucket_name, prefix=prefix)
            if not objects:
                return None
                
            # Sort by last modified
            objects = sorted(objects, key=lambda x: x.last_modified, reverse=True)
            latest = objects[0].object_name
            
            return latest
        except Exception as e:
            logger.error(f"Error getting latest model from MinIO: {str(e)}")
            return None
