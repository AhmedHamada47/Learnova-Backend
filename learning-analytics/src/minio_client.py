from minio import Minio
from minio.error import S3Error
from loguru import logger
import io
import config
import os
import joblib
import urllib.parse
import socket
import time

class MinioClient:
    """Client for interacting with MinIO (S3-compatible) storage"""
    
    def __init__(self):
        """Initialize MinIO client"""
        self.client = None
        self.initialize_client()
        
    def initialize_client(self):
        """Initialize the MinIO client"""
        try:
            # Parse the endpoint URL and handle errors properly
            endpoint_url = config.MINIO_ENDPOINT.strip()
            
            # Determine if we should use SSL
            # Check if MINIO_USE_SSL is a string or a boolean
            if hasattr(config, 'MINIO_USE_SSL'):
                if isinstance(config.MINIO_USE_SSL, str):
                    secure = config.MINIO_USE_SSL.lower() == "true"
                elif isinstance(config.MINIO_USE_SSL, bool):
                    secure = config.MINIO_USE_SSL
                else:
                    secure = False
            else:
                secure = False
            
            # Remove protocol if present
            if endpoint_url.startswith('http://'):
                endpoint_url = endpoint_url[7:]
                secure = False
            elif endpoint_url.startswith('https://'):
                endpoint_url = endpoint_url[8:]
                secure = True
            
            # Remove any trailing slash
            endpoint_url = endpoint_url.rstrip('/')
            
            # Extract host and port
            if ':' in endpoint_url:
                host, port_str = endpoint_url.split(':', 1)
                try:
                    port = int(port_str)
                except ValueError:
                    port = 443 if secure else 80
            else:
                host = endpoint_url
                # Use the port from config if available, otherwise use default ports
                port = int(config.MINIO_PORT) if hasattr(config, 'MINIO_PORT') else (443 if secure else 80)
            
            logger.info(f"Connecting to MinIO at {host}:{port} (secure={secure})")
            
            # Check if host is reachable before attempting connection
            try:
                self._check_host_reachable(host, port)
            except ConnectionError as e:
                logger.error(f"MinIO host is not reachable: {str(e)}")
                logger.error("MinIO storage will not be available")
                raise
            
            # Create MinIO client
            self.client = Minio(
                f"{host}:{port}",
                access_key=config.MINIO_ACCESS_KEY,
                secret_key=config.MINIO_SECRET_KEY,
                secure=secure
            )
            
            # Try to list buckets to verify connection
            try:
                buckets = self.client.list_buckets()
                logger.info(f"Successfully connected to MinIO, found {len(buckets)} buckets")
            except Exception as e:
                logger.error(f"Failed to list MinIO buckets: {str(e)}")
                logger.error("MinIO storage functionality may be limited")
                # Continue without raising - we might still be able to work with this client
            
            # Ensure bucket exists if specified
            model_bucket = getattr(config, 'MINIO_MODEL_BUCKET', None)
            if model_bucket:
                try:
                    self.ensure_bucket_exists(model_bucket)
                except Exception as e:
                    logger.error(f"Failed to ensure bucket {model_bucket} exists: {str(e)}")
                    logger.error("Model storage functionality may be limited")
                    # Continue without raising - we might still be able to work with other buckets
            
            logger.info(f"MinIO client initialized successfully, connected to {host}:{port}")
        except Exception as e:
            logger.error(f"Failed to initialize MinIO client: {str(e)}")
            raise
    
    def _check_host_reachable(self, host, port, timeout=5):
        """Check if a host is reachable on the specified port"""
        try:
            # Use a socket to test connection
            sock = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
            sock.settimeout(timeout)
            result = sock.connect_ex((host, port))
            sock.close()
            
            if result != 0:
                logger.warning(f"MinIO host {host}:{port} is not reachable (code {result})")
                raise ConnectionError(f"Cannot connect to MinIO at {host}:{port}")
            
            logger.info(f"MinIO host {host}:{port} is reachable")
            return True
        except Exception as e:
            logger.warning(f"Error checking MinIO host {host}:{port}: {str(e)}")
            raise
    
    def ensure_bucket_exists(self, bucket_name):
        """Ensure that a bucket exists, create it if it doesn't"""
        if not bucket_name:
            logger.warning("No bucket name provided")
            return False
            
        try:
            if not self.client.bucket_exists(bucket_name):
                try:
                    self.client.make_bucket(bucket_name)
                    logger.info(f"Created bucket: {bucket_name}")
                except Exception as e:
                    logger.error(f"Failed to create bucket {bucket_name}: {str(e)}")
                    return False
            else:
                logger.info(f"Bucket already exists: {bucket_name}")
            return True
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
        if not self.client:
            logger.error("MinIO client not initialized")
            return None
            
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
        if not self.client:
            logger.error("MinIO client not initialized")
            return None
            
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
        if not self.client:
            logger.error("MinIO client not initialized")
            return None
            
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
        if not self.client:
            logger.error("MinIO client not initialized")
            return None
            
        try:
            data = self.load_object(bucket_name, object_name)
            if not data:
                return None
                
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
        if not self.client:
            logger.error("MinIO client not initialized")
            return []
            
        try:
            objects = self.client.list_objects(
                bucket_name, prefix=prefix, recursive=recursive
            )
            return list(objects)
        except Exception as e:
            logger.error(f"Error listing objects in MinIO: {str(e)}")
            return []
    
    def get_latest_model(self, bucket_name, prefix):
        """
        Get the latest model from MinIO
        
        Args:
            bucket_name: Name of the bucket
            prefix: Prefix to filter objects
            
        Returns:
            The latest model object name, or None if no models found
        """
        if not self.client:
            logger.error("MinIO client not initialized")
            return None
            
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
