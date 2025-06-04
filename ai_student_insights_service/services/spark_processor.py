"""
Spark Streaming Service for Feature Engineering
"""

from pyspark.sql import SparkSession
from pyspark.sql.functions import (
    col, window, avg, count, sum, stddev, min, max,
    when, expr, collect_list, from_json, to_json, countDistinct
)
from pyspark.sql.types import (
    StructType, StructField, StringType, IntegerType,
    FloatType, TimestampType, ArrayType, BooleanType
)
from pyspark.streaming import StreamingContext
from loguru import logger
import json
from typing import Dict, List, Optional
import time

from config.config import settings
from services.neo4j_client import Neo4jClient


class SparkProcessor:
    """Spark streaming processor for real-time feature engineering"""
    
    def __init__(self):
        self.spark = None
        self.neo4j_client = Neo4jClient()
        self.initialize_spark()
        
    def initialize_spark(self):
        """Initialize Spark session with proper configuration"""
        try:
            self.spark = SparkSession.builder \
                .appName(settings.spark.app_name) \
                .master(settings.spark.master_url) \
                .config("spark.executor.memory", settings.spark.executor_memory) \
                .config("spark.executor.cores", settings.spark.executor_cores) \
                .config("spark.sql.streaming.checkpointLocation", settings.spark.checkpoint_dir) \
                .config("spark.jars.packages", "org.apache.spark:spark-sql-kafka-0-10_2.12:3.4.0") \
                .getOrCreate()
            
            # Set log level
            self.spark.sparkContext.setLogLevel("WARN")
            
            logger.info("Spark session initialized successfully")
            
        except Exception as e:
            logger.error(f"Failed to initialize Spark session: {str(e)}")
            raise
    
    def get_kafka_schema(self) -> StructType:
        """Define schema for Kafka CDC messages"""
        return StructType([
            StructField("_tenant_id", StringType(), True),
            StructField("_table", StringType(), True),
            StructField("_op", StringType(), True),
            StructField("_ts_ms", IntegerType(), True),
            StructField("id", StringType(), True),
            StructField("user_id", StringType(), True),
            StructField("online_exam_id", StringType(), True),
            StructField("course_id", StringType(), True),
            StructField("course_idea_id", StringType(), True),
            StructField("question_id", StringType(), True),
            StructField("student_percentage", FloatType(), True),
            StructField("is_finished", BooleanType(), True),
            StructField("hardness", IntegerType(), True),
            StructField("type", StringType(), True),
            StructField("name", StringType(), True),
            StructField("email", StringType(), True),
            StructField("start_at", StringType(), True),
            StructField("end_at", StringType(), True)
        ])
    
    def process_streaming_data(self):
        """Process streaming data from Kafka and generate features"""
        try:
            # Read from Kafka
            df = self.spark \
                .readStream \
                .format("kafka") \
                .option("kafka.bootstrap.servers", settings.kafka.bootstrap_servers) \
                .option("subscribe", settings.kafka.topics_pattern) \
                .option("startingOffsets", "latest") \
                .load()
            
            # Parse JSON data
            schema = self.get_kafka_schema()
            parsed_df = df.select(
                col("topic"),
                col("partition"),
                col("offset"),
                from_json(col("value").cast("string"), schema).alias("data")
            )
            
            # Extract fields
            extracted_df = parsed_df.select(
                col("topic"),
                col("data._tenant_id").alias("tenant_id"),
                col("data._table").alias("table_name"),
                col("data._op").alias("operation"),
                col("data.*")
            )
            
            # Process different tables
            # Process exam results for performance features
            exam_results_df = extracted_df.filter(col("table_name") == "online_passed_exams")
            
            # Calculate student performance features
            performance_features = self._calculate_performance_features(exam_results_df)
            
            # Process questions for difficulty analysis
            questions_df = extracted_df.filter(col("table_name") == "questions")
            question_features = self._calculate_question_features(questions_df)
            
            # Start streaming queries
            # Write performance features to Neo4j
            performance_query = performance_features.writeStream \
                .outputMode("update") \
                .foreachBatch(self._write_performance_to_neo4j) \
                .trigger(processingTime=f"{settings.spark.batch_duration_seconds} seconds") \
                .start()
            
            # Write question features to Neo4j
            question_query = question_features.writeStream \
                .outputMode("update") \
                .foreachBatch(self._write_questions_to_neo4j) \
                .trigger(processingTime=f"{settings.spark.batch_duration_seconds} seconds") \
                .start()
            
            # Await termination
            performance_query.awaitTermination()
            question_query.awaitTermination()
            
        except Exception as e:
            logger.error(f"Error in streaming processing: {str(e)}")
            raise
    
    def _calculate_performance_features(self, df):
        """Calculate student performance features"""
        # Window by tenant and student
        windowed_df = df \
            .withWatermark("_ts_ms", "1 minute") \
            .groupBy(
                window(col("_ts_ms"), "5 minutes", "1 minute"),
                col("tenant_id"),
                col("user_id")
            )
        
        # Calculate features
        features_df = windowed_df.agg(
            count("online_exam_id").alias("exam_count"),
            avg("student_percentage").alias("avg_percentage"),
            min("student_percentage").alias("min_percentage"),
            max("student_percentage").alias("max_percentage"),
            stddev("student_percentage").alias("std_percentage"),
            sum(when(col("student_percentage") >= 60, 1).otherwise(0)).alias("passed_count"),
            sum(when(col("is_finished") == True, 1).otherwise(0)).alias("completed_count")
        )
        
        # Add derived features
        features_df = features_df \
            .withColumn("pass_rate", 
                when(col("exam_count") > 0, col("passed_count") / col("exam_count"))
                .otherwise(0)) \
            .withColumn("completion_rate",
                when(col("exam_count") > 0, col("completed_count") / col("exam_count"))
                .otherwise(0))
        
        return features_df
    
    def _calculate_question_features(self, df):
        """Calculate question difficulty features"""
        # Group by tenant and course idea
        grouped_df = df \
            .groupBy(
                col("tenant_id"),
                col("course_idea_id")
            )
        
        # Calculate features
        features_df = grouped_df.agg(
            count("question_id").alias("question_count"),
            avg("hardness").alias("avg_hardness"),
            collect_list("type").alias("question_types")
        )
        
        return features_df
    
    def _write_performance_to_neo4j(self, batch_df, batch_id):
        """Write performance features to Neo4j"""
        try:
            # Collect batch data
            rows = batch_df.collect()
            
            for row in rows:
                features = {
                    "exam_count": row["exam_count"],
                    "avg_percentage": row["avg_percentage"],
                    "min_percentage": row["min_percentage"],
                    "max_percentage": row["max_percentage"],
                    "std_percentage": row["std_percentage"],
                    "pass_rate": row["pass_rate"],
                    "completion_rate": row["completion_rate"],
                    "window_start": row["window"]["start"].isoformat(),
                    "window_end": row["window"]["end"].isoformat()
                }
                
                # Store features in Neo4j
                self.neo4j_client.store_student_features(
                    tenant_id=row["tenant_id"],
                    student_id=row["user_id"],
                    features=features
                )
            
            logger.info(f"Wrote {len(rows)} performance features to Neo4j (batch {batch_id})")
            
        except Exception as e:
            logger.error(f"Error writing performance features to Neo4j: {str(e)}")
    
    def _write_questions_to_neo4j(self, batch_df, batch_id):
        """Write question features to Neo4j"""
        try:
            # For now, just log the features
            # In production, you would write these to Neo4j
            rows = batch_df.collect()
            logger.info(f"Processed {len(rows)} question features (batch {batch_id})")
            
        except Exception as e:
            logger.error(f"Error writing question features: {str(e)}")
    
    def process_batch_data(self, tenant_id: str):
        """Process batch data for a specific tenant"""
        try:
            # Get all student performance data from Neo4j
            performance_data = self.neo4j_client.get_all_students_performance(tenant_id)
            
            if not performance_data:
                logger.warning(f"No performance data found for tenant {tenant_id}")
                return None
            
            # Flatten the nested performance data structure
            flattened_data = []
            for student_record in performance_data:
                student_id = student_record['student_id']
                performance_list = student_record['performance_data']
                
                for perf_item in performance_list:
                    # Handle cases where performance_data might be empty or None
                    if perf_item and perf_item.get('course_idea_id'):
                        # Helper function to extract Neo4j integer values
                        def extract_neo4j_int(value, default=0):
                            if isinstance(value, dict) and 'low' in value:
                                return value['low']
                            elif isinstance(value, (int, float)):
                                return value
                            else:
                                return default
                        
                        flattened_data.append({
                            'student_id': student_id,
                            'course_idea_id': perf_item.get('course_idea_id'),
                            'course_idea_name': perf_item.get('course_idea_name'),
                            'course_id': perf_item.get('course_id'),
                            'percentage': float(perf_item.get('percentage', 0)),
                            'total_answers': extract_neo4j_int(perf_item.get('total_answers'), 0),
                            'question_hardness': extract_neo4j_int(perf_item.get('question_hardness'), 1),
                            'exam_id': perf_item.get('exam_id') or 'unknown'
                        })
            
            if not flattened_data:
                logger.warning(f"No flattened performance data for tenant {tenant_id}")
                return None
            
            # Convert to Spark DataFrame
            df = self.spark.createDataFrame(flattened_data)
            
            # Calculate aggregated features per student and course idea
            features_df = df.groupBy("student_id", "course_idea_id").agg(
                count("exam_id").alias("attempts"),
                avg("percentage").alias("avg_score"),
                min("percentage").alias("min_score"),
                max("percentage").alias("max_score"),
                avg("question_hardness").alias("avg_attempted_hardness")
            )
            
            # Calculate overall student features
            student_features = df.groupBy("student_id").agg(
                count("exam_id").alias("total_exams"),
                avg("percentage").alias("overall_avg_score"),
                countDistinct("course_idea_id").alias("unique_course_ideas_attempted")
            )
            
            # Join features
            final_features = features_df.join(
                student_features,
                on="student_id",
                how="left"
            )
            
            # Convert to Pandas for ML processing
            pandas_df = final_features.toPandas()
            logger.info(f"Successfully processed {len(pandas_df)} feature records for tenant {tenant_id}")
            return pandas_df
            
        except Exception as e:
            logger.error(f"Error processing batch data: {str(e)}")
            return None
    
    def stop(self):
        """Stop Spark session"""
        if self.spark:
            self.spark.stop()
            logger.info("Spark session stopped")


# Export the Spark processor
__all__ = ["SparkProcessor"]
