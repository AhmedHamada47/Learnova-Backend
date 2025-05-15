from pyspark.sql import SparkSession
from pyspark.sql.functions import col, count, avg, min, max, stddev, expr
from pyspark.sql.types import StructType, StructField, StringType, IntegerType, BooleanType, FloatType, TimestampType
import pandas as pd
import numpy as np
from sklearn.cluster import AgglomerativeClustering
from sklearn.preprocessing import StandardScaler
from sklearn.decomposition import PCA
import uuid
from loguru import logger
import time
import config
from neo4j_writer import Neo4jWriter

class SparkProcessor:
    """Processes data with PySpark and identifies student weaknesses"""
    
    def __init__(self):
        self.spark = None
        self.neo4j_writer = Neo4jWriter()
        
        # Initialize MinIO client safely
        self.minio_client = None
        try:
            from minio_client import MinioClient
            self.minio_client = MinioClient()
            logger.info("MinIO client initialized for Spark processor")
        except Exception as e:
            logger.warning(f"Failed to initialize MinIO client: {str(e)}")
            logger.info("Spark processor will run with limited functionality (no model storage/retrieval)")
        
        self.initialize_spark()
        self.feature_data = {}  # Cache for feature data
        self.last_feature_update = 0
        self.last_model_update = 0
        self.last_batch_processing = 0
        
    def initialize_spark(self):
        """Initialize Spark session"""
        try:
            self.spark = SparkSession.builder \
                .appName(config.SPARK_APP_NAME) \
                .master(config.SPARK_MASTER_URL) \
                .config("spark.executor.memory", config.SPARK_EXECUTOR_MEMORY) \
                .config("spark.executor.cores", config.SPARK_EXECUTOR_CORES) \
                .config("spark.sql.adaptive.enabled", "true") \
                .getOrCreate()
                
            logger.info("Spark session initialized successfully")
        except Exception as e:
            logger.error(f"Failed to initialize Spark session: {str(e)}")
            raise
    
    def process_message(self, message):
        """
        Process a message from Kafka
        
        Args:
            message: Message data from Kafka
        """
        try:
            # Extract table name and tenant_id
            table = message.get('_table')
            tenant_id = message.get('tenant_id')
            
            if not table or not tenant_id:
                logger.warning(f"Message missing table or tenant_id: {message}")
                return
            
            # Save raw data for batch processing if enabled
            raw_id = None
            if hasattr(config, 'SAVE_RAW_DATA') and config.SAVE_RAW_DATA:
                raw_id = self.neo4j_writer.save_raw_data(
                    tenant_id=tenant_id,
                    data_type=table,
                    data=message,
                    processed=False,
                    flagged=False
                )
                logger.debug(f"Saved raw data with ID {raw_id}")
            
            # Handle different types of messages based on table
            if table == 'questions':
                self._handle_question(tenant_id, message)
            elif table == 'online_exam_student_answers':
                self._handle_student_answer(tenant_id, message)
            elif table == 'course_ideas':
                self._handle_course_idea(tenant_id, message)
            
            # If we saved the raw data, mark it as processed
            if raw_id:
                self.neo4j_writer.mark_raw_data_processed(raw_id, processed=True)
            
            # Check if we need to update features, models, or run batch processing
            self._check_updates()
            
        except Exception as e:
            logger.error(f"Error processing message: {str(e)}")
            # If there was an error and we saved raw data, flag it
            if raw_id:
                self.neo4j_writer.flag_raw_data(raw_id, flagged=True, reason=str(e))
    
    def _handle_question(self, tenant_id, data):
        """Handle question data"""
        question_id = data.get('id')
        course_idea_id = data.get('course_idea_id')
        
        if not question_id or not course_idea_id:
            return
        
        properties = {
            'name': data.get('name', ''),
            'text': data.get('text', ''),
            'hardness': data.get('hardness', '1'),
            'type': data.get('type', ''),
        }
        
        self.neo4j_writer.upsert_question(tenant_id, question_id, course_idea_id, properties)
        logger.debug(f"Processed question {question_id} for tenant {tenant_id}")
    
    def _handle_course_idea(self, tenant_id, data):
        """Handle course idea data"""
        course_idea_id = data.get('id')
        
        if not course_idea_id:
            return
        
        properties = {
            'name': data.get('name', ''),
            'course_id': data.get('course_id', ''),
            'order': data.get('order', 0),
        }
        
        self.neo4j_writer.upsert_course_idea(tenant_id, course_idea_id, properties)
        logger.debug(f"Processed course idea {course_idea_id} for tenant {tenant_id}")
    
    def _handle_student_answer(self, tenant_id, data):
        """Handle student answer data"""
        student_id = data.get('user_id')
        question_id = data.get('question_id')
        is_correct = data.get('is_correct', False)
        time_taken = data.get('time_taken_to_answer')
        
        if not student_id or not question_id:
            return
        
        # Create student if not exists
        self.neo4j_writer.upsert_student(tenant_id, student_id)
        
        # Record the answer
        properties = {
            'online_passed_exam_id': data.get('online_passed_exam_id'),
            'student_awarded_mark': data.get('student_awarded_mark'),
            'max_question_mark': data.get('max_question_mark'),
        }
        
        self.neo4j_writer.record_student_answer(
            tenant_id, student_id, question_id, is_correct, time_taken, properties
        )
        
        logger.debug(f"Processed student answer from {student_id} for question {question_id}, tenant {tenant_id}")
    
    def _check_updates(self):
        """Check if we need to update features, models, or run batch processing"""
        current_time = time.time()
        
        # Get update intervals with safe defaults
        feature_interval = getattr(config, 'FEATURE_UPDATE_INTERVAL', 3600)  # 1 hour default
        model_interval = getattr(config, 'MODEL_UPDATE_INTERVAL', 86400)  # 1 day default
        batch_interval = getattr(config, 'BATCH_PROCESSING_INTERVAL', 604800)  # 1 week default
        
        # Update features if needed
        if current_time - self.last_feature_update > feature_interval:
            self.update_features()
            self.last_feature_update = current_time
        
        # Update model if needed
        if current_time - self.last_model_update > model_interval:
            self.identify_weaknesses()
            self.last_model_update = current_time
            
        # Run batch processing if needed
        if current_time - self.last_batch_processing > batch_interval:
            self.process_batch()
            self.last_batch_processing = current_time
    
    def process_batch(self):
        """Process a batch of unprocessed data"""
        logger.info("Starting batch processing of unprocessed data")
        
        try:
            # Get max records with safe default
            max_records = getattr(config, 'BATCH_PROCESSING_MAX_RECORDS', 1000)
            
            # Get unprocessed data
            unprocessed = self.neo4j_writer.get_unprocessed_raw_data(
                limit=max_records
            )
            
            logger.info(f"Found {len(unprocessed)} unprocessed records for batch processing")
            
            # Process each record
            for record in unprocessed:
                try:
                    # Get the record data
                    record_id = record["id"]
                    tenant_id = record["tenant_id"]
                    data_type = record["data_type"]
                    data = record["data"]
                    
                    # Add table and tenant_id for processing
                    data["_table"] = data_type
                    if "tenant_id" not in data:
                        data["tenant_id"] = tenant_id
                    
                    # Process the record
                    logger.debug(f"Batch processing record {record_id}")
                    self.process_message(data)
                    
                    # Mark as processed
                    self.neo4j_writer.mark_raw_data_processed(record_id)
                    
                except Exception as e:
                    logger.error(f"Error batch processing record {record['id']}: {str(e)}")
                    self.neo4j_writer.flag_raw_data(record["id"], True, reason=str(e))
            
            # Update features and model after batch processing
            if unprocessed:
                self.update_features()
                self.identify_weaknesses()
                
            logger.info("Batch processing completed")
            
        except Exception as e:
            logger.error(f"Error during batch processing: {str(e)}")
    
    def update_features(self):
        """Update feature matrix for all tenants"""
        logger.info("Updating feature matrix...")
        
        # For each tenant, create a feature matrix
        with self.neo4j_writer.driver.session() as session:
            # Get all tenant IDs
            result = session.run("MATCH (t:Tenant) RETURN t.id AS tenant_id")
            tenant_ids = [record["tenant_id"] for record in result]
            
            for tenant_id in tenant_ids:
                try:
                    self._update_tenant_features(tenant_id)
                except Exception as e:
                    logger.error(f"Error updating features for tenant {tenant_id}: {str(e)}")
    
    def _update_tenant_features(self, tenant_id):
        """Update feature matrix for a specific tenant"""
        logger.info(f"Updating features for tenant {tenant_id}")
        
        # Get student performance data from Neo4j
        with self.neo4j_writer.driver.session() as session:
            query = """
            MATCH (s:Student {tenant_id: $tenant_id})-[a:ANSWERED]->(q:Question {tenant_id: $tenant_id})-[:BELONGS_TO_CONCEPT]->(c:CourseIdea {tenant_id: $tenant_id})
            RETURN s.id AS student_id, 
                   c.id AS course_idea_id,
                   c.name AS course_idea_name,
                   count(a) AS total_answers,
                   sum(CASE WHEN a.is_correct = true THEN 1 ELSE 0 END) AS correct_answers,
                   avg(CASE WHEN a.time_taken IS NOT NULL THEN a.time_taken ELSE NULL END) AS avg_time_taken
            """
            
            result = session.run(query, tenant_id=tenant_id)
            data = [dict(record) for record in result]
            
            if not data:
                logger.warning(f"No performance data found for tenant {tenant_id}")
                return
            
            # Convert to DataFrame
            df = pd.DataFrame(data)
            
            # Calculate features
            df['accuracy'] = df['correct_answers'] / df['total_answers']
            df['normalized_time'] = df['avg_time_taken'] / df.groupby('course_idea_id')['avg_time_taken'].transform('mean')
            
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
            min_samples = getattr(config, 'MIN_SAMPLES_PER_COURSE_IDEA', 5)
            col_counts = (features != 0).sum()
            valid_cols = col_counts[col_counts >= min_samples].index
            features = features[valid_cols]
            
            # Store in cache
            self.feature_data[tenant_id] = {
                'features': features,
                'course_ideas': {
                    col.split('_', 1)[1]: col.split('_', 1)[0]
                    for col in features.columns
                },
                'last_updated': time.time()
            }
            
            # Save the features to MinIO if available
            if self.minio_client:
                try:
                    # Convert features to CSV
                    csv_data = features.to_csv().encode('utf-8')
                    model_bucket = getattr(config, 'MINIO_MODEL_BUCKET', 'ml-data')
                    feature_key = f"features/{tenant_id}/features_{int(time.time())}.csv"
                    self.minio_client.save_object(model_bucket, feature_key, csv_data)
                    logger.info(f"Saved features to MinIO: {feature_key}")
                except Exception as e:
                    logger.error(f"Error saving features to MinIO: {str(e)}")
            
            logger.info(f"Updated features for tenant {tenant_id}: {features.shape[0]} students, {features.shape[1]} features")
    
    def identify_weaknesses(self):
        """Identify student weakness patterns using clustering"""
        logger.info("Identifying weakness patterns...")
        
        for tenant_id, data in self.feature_data.items():
            try:
                features = data['features']
                course_ideas = data['course_ideas']
                
                if features.empty or features.shape[0] < 3:
                    logger.warning(f"Not enough data for tenant {tenant_id}")
                    continue
                
                # Normalize features
                scaler = StandardScaler()
                scaled_features = scaler.fit_transform(features.fillna(0))
                
                # Get number of clusters with safe default
                n_clusters = getattr(config, 'CLUSTERING_N_CLUSTERS', 3)
                
                # Apply clustering
                clustering = AgglomerativeClustering(
                    n_clusters=min(n_clusters, features.shape[0]),
                    linkage='ward'
                )
                clusters = clustering.fit_predict(scaled_features)
                
                # Add cluster assignments
                features_with_clusters = features.copy()
                features_with_clusters['cluster'] = clusters
                
                # Identify weakness patterns
                self._identify_cluster_weaknesses(tenant_id, features_with_clusters, course_ideas)
                
                # Save the model to MinIO if available
                if self.minio_client:
                    try:
                        from joblib import dump
                        import io
                        
                        # Save scaler and clustering model
                        with io.BytesIO() as f:
                            dump({'scaler': scaler, 'clustering': clustering}, f)
                            f.seek(0)
                            model_bucket = getattr(config, 'MINIO_MODEL_BUCKET', 'ml-data')
                            model_key = f"models/{tenant_id}/weakness_model_{int(time.time())}.joblib"
                            self.minio_client.save_object(model_bucket, model_key, f.getvalue())
                            logger.info(f"Saved model to MinIO: {model_key}")
                    except Exception as e:
                        logger.error(f"Error saving model to MinIO: {str(e)}")
                
                logger.info(f"Completed weakness identification for tenant {tenant_id}")
                
            except Exception as e:
                logger.error(f"Error identifying weaknesses for tenant {tenant_id}: {str(e)}")
    
    def _identify_cluster_weaknesses(self, tenant_id, df, course_ideas):
        """Identify weakness patterns in each cluster"""
        # For each cluster
        for cluster in df['cluster'].unique():
            # Get students in this cluster
            cluster_df = df[df['cluster'] == cluster]
            student_ids = cluster_df.index.tolist()
            
            if len(student_ids) < 2:
                continue
                
            # Find the weakest course ideas for this cluster
            cluster_means = cluster_df.drop('cluster', axis=1).mean()
            all_means = df.drop('cluster', axis=1).mean()
            
            # Calculate relative weakness (negative values indicate worse than average)
            relative_weakness = cluster_means - all_means
            
            # Sort by weakness
            weakness_sorted = relative_weakness.sort_values()
            
            # Get top 3 weakest course ideas
            top_weaknesses = weakness_sorted.head(3)
            
            # Only consider actual weaknesses (below average)
            top_weaknesses = top_weaknesses[top_weaknesses < 0]
            
            if top_weaknesses.empty:
                continue
                
            # Extract course idea IDs
            weak_course_ideas = []
            for col in top_weaknesses.index:
                feature_type, course_idea_id = col.split('_', 1)
                if course_idea_id not in weak_course_ideas:
                    weak_course_ideas.append(course_idea_id)
            
            # Create a unique pattern ID
            pattern_id = f"wp-{tenant_id}-{cluster}-{uuid.uuid4().hex[:8]}"
            
            # Calculate severity (1-10 scale based on how far below average)
            max_weakness = abs(top_weaknesses.min())
            severity = min(10, int(max_weakness * 10) + 1)
            
            # Generate description
            description = f"Group of {len(student_ids)} students showing difficulty with related concepts"
            
            # Generate recommendations
            recommendations = [
                "Provide targeted supplementary materials",
                "Consider revisiting these concepts in class",
                "Form study groups focusing on these specific areas"
            ]
            
            # Record pattern in Neo4j
            self.neo4j_writer.record_weakness_pattern(
                pattern_id=pattern_id,
                tenant_id=tenant_id,
                course_idea_ids=weak_course_ideas,
                student_ids=student_ids,
                severity=severity,
                description=description,
                recommendations=recommendations
            )
            
            logger.info(f"Recorded weakness pattern {pattern_id} for tenant {tenant_id}, affecting {len(student_ids)} students")
