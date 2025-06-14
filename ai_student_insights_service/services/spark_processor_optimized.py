"""
Optimized Spark Streaming Service for High-Performance Feature Engineering

Key optimizations:
1. Efficient data processing with reduced transformations
2. Optimized Spark session configuration
3. Batch processing with size limits
4. Caching for repeated operations
5. Memory-efficient operations
"""

from pyspark.sql import SparkSession
from pyspark.sql.functions import (
    col, avg, count, sum, min, max, when, countDistinct
)
from pyspark.sql.types import (
    StructType, StructField, StringType, IntegerType,
    FloatType, BooleanType
)
from loguru import logger
import pandas as pd
from typing import Dict, List, Optional
import time
from datetime import datetime

from config.config import settings
from services.neo4j_client_optimized import OptimizedNeo4jClient


class OptimizedSparkProcessor:
    """Optimized Spark processor for high-performance feature engineering"""
    
    def __init__(self):
        self.spark = None
        self.neo4j_client = OptimizedNeo4jClient()
        self.cache = {}
        self.cache_ttl = settings.service.cache_ttl_minutes * 60  # Convert to seconds
        self.initialize_spark()
        
    def initialize_spark(self):
        """Initialize Spark session with optimized configuration"""
        try:
            self.spark = SparkSession.builder \
                .appName(settings.spark.app_name) \
                .master(settings.spark.master_url) \
                .config("spark.executor.memory", settings.spark.executor_memory) \
                .config("spark.executor.cores", settings.spark.executor_cores) \
                .config("spark.driver.memory", settings.spark.driver_memory) \
                .config("spark.driver.maxResultSize", settings.spark.max_result_size) \
                .config("spark.sql.adaptive.enabled", settings.spark.sql_adaptive_enabled) \
                .config("spark.sql.adaptive.coalesce.partitions.enabled", settings.spark.sql_adaptive_coalesce_partitions_enabled) \
                .config("spark.serializer", settings.spark.serializer) \
                .config("spark.executor.memoryFraction", settings.spark.executor_memory_fraction) \
                .config("spark.storage.memoryFraction", settings.spark.storage_memory_fraction) \
                .config("spark.sql.execution.arrow.pyspark.enabled", "true") \
                .config("spark.sql.adaptive.shuffle.targetPostShuffleInputSize", "64MB") \
                .config("spark.sql.adaptive.skewJoin.enabled", "true") \
                .config("spark.sql.streaming.checkpointLocation", settings.spark.checkpoint_dir) \
                .getOrCreate()
            
            # Set optimized log level
            self.spark.sparkContext.setLogLevel("WARN")
            
            # Enable dynamic allocation for better resource utilization
            self.spark.conf.set("spark.dynamicAllocation.enabled", "true")
            self.spark.conf.set("spark.dynamicAllocation.minExecutors", "1")
            self.spark.conf.set("spark.dynamicAllocation.maxExecutors", "4")
            
            logger.info("Optimized Spark session initialized successfully with enhanced configuration")
            
        except Exception as e:
            logger.error(f"Failed to initialize optimized Spark session: {str(e)}")
            raise
    
    def _is_cache_valid(self, timestamp: float) -> bool:
        """Check if cache entry is still valid"""
        return time.time() - timestamp < self.cache_ttl
    
    def _get_cached_result(self, cache_key: str):
        """Get cached result if valid"""
        if cache_key in self.cache:
            data, timestamp = self.cache[cache_key]
            if self._is_cache_valid(timestamp):
                logger.debug(f"Using cached result for key: {cache_key}")
                return data
        return None
    
    def _cache_result(self, cache_key: str, data):
        """Cache result with timestamp"""
        self.cache[cache_key] = (data, time.time())
    
    def process_batch_data_optimized(self, tenant_id: str, use_cache: bool = True) -> Optional[pd.DataFrame]:
        """
        Optimized batch data processing with caching and performance improvements
        
        Args:
            tenant_id: Tenant ID
            use_cache: Whether to use caching
            
        Returns:
            Processed DataFrame or None if insufficient data
        """
        cache_key = f"batch_data_{tenant_id}"
        
        # Check cache first
        if use_cache:
            cached_result = self._get_cached_result(cache_key)
            if cached_result is not None:
                return cached_result
        
        try:
            start_time = time.time()
            
            # Get performance summary first to check if we have enough data
            summary = self.neo4j_client.get_students_performance_summary(tenant_id)
            
            if summary["total_students"] < settings.service.min_students_for_clustering:
                logger.warning(f"Insufficient students for clustering: {summary['total_students']} < {settings.service.min_students_for_clustering}")
                return None
            
            # Process data in batches if we have many students
            max_students = settings.service.max_students_per_batch
            all_performance_data = []
            
            if summary["total_students"] <= max_students:
                # Small dataset - process all at once
                performance_data = self.neo4j_client.get_all_students_performance_optimized(
                    tenant_id, limit=max_students
                )
                all_performance_data = performance_data
            else:
                # Large dataset - process in batches
                logger.info(f"Processing {summary['total_students']} students in batches of {max_students}")
                
                offset = 0
                while True:
                    batch_data = self.neo4j_client.get_all_students_performance_optimized(
                        tenant_id, limit=max_students, offset=offset
                    )
                    
                    if not batch_data:
                        break
                    
                    all_performance_data.extend(batch_data)
                    offset += max_students
                    
                    # Limit total processing to avoid memory issues
                    if len(all_performance_data) >= max_students * 2:
                        logger.info(f"Limiting processing to {len(all_performance_data)} students for performance")
                        break
            
            if not all_performance_data:
                logger.warning(f"No performance data found for tenant {tenant_id}")
                return None
            
            # Flatten data efficiently
            flattened_data = self._flatten_performance_data_optimized(all_performance_data)
            
            if not flattened_data:
                logger.warning(f"No flattened performance data for tenant {tenant_id}")
                return None
            
            # Create Spark DataFrame with optimized schema
            df = self._create_optimized_dataframe(flattened_data)
            
            if df is None:
                return None
            
            # Cache DataFrame for reuse
            df.cache()
            
            # Process features efficiently
            features_df = self._calculate_optimized_features(df)
            
            # Convert to Pandas efficiently
            pandas_df = features_df.toPandas()
            
            processing_time = time.time() - start_time
            logger.info(f"Optimized batch processing completed in {processing_time:.2f}s: {len(pandas_df)} feature records for tenant {tenant_id}")
            
            # Cache the result
            if use_cache:
                self._cache_result(cache_key, pandas_df)
            
            return pandas_df
            
        except Exception as e:
            logger.error(f"Error in optimized batch data processing: {str(e)}")
            return None
    
    def _flatten_performance_data_optimized(self, performance_data: List[Dict]) -> List[Dict]:
        """Optimized data flattening with reduced memory usage"""
        flattened_data = []
        
        for student_record in performance_data:
            student_id = student_record.get('student_id')
            performance_list = student_record.get('performance_data', [])
            
            if not student_id or not performance_list:
                continue
            
            for perf_item in performance_list:
                if not perf_item or not perf_item.get('course_idea_id'):
                    continue
                
                # Simplified data extraction for performance
                try:
                    flattened_data.append({
                        'student_id': str(student_id),
                        'course_idea_id': str(perf_item.get('course_idea_id')),
                        'course_idea_name': str(perf_item.get('course_idea_name', '')),
                        'course_id': str(perf_item.get('course_id', '')),
                        'percentage': float(perf_item.get('percentage', 0)),
                        'total_answers': int(perf_item.get('total_answers', 0)),
                        'question_hardness': int(perf_item.get('question_hardness', 1))
                    })
                except (ValueError, TypeError) as e:
                    logger.debug(f"Skipping invalid performance record: {e}")
                    continue
        
        return flattened_data
    
    def _create_optimized_dataframe(self, flattened_data: List[Dict]) -> Optional[object]:
        """Create Spark DataFrame with optimized schema"""
        if not flattened_data:
            return None
        
        try:
            # Define optimized schema
            schema = StructType([
                StructField("student_id", StringType(), False),
                StructField("course_idea_id", StringType(), False),
                StructField("course_idea_name", StringType(), True),
                StructField("course_id", StringType(), True),
                StructField("percentage", FloatType(), False),
                StructField("total_answers", IntegerType(), False),
                StructField("question_hardness", IntegerType(), False)
            ])
            
            # Create DataFrame with schema for better performance
            df = self.spark.createDataFrame(flattened_data, schema=schema)
            
            # Add basic validation
            df = df.filter(
                (col("percentage") >= 0) & 
                (col("percentage") <= 100) & 
                (col("total_answers") > 0)
            )
            
            return df
            
        except Exception as e:
            logger.error(f"Error creating optimized DataFrame: {str(e)}")
            return None
    
    def _calculate_optimized_features(self, df):
        """Calculate features with optimized aggregations"""
        try:
            # Efficient aggregation with reduced complexity
            features_df = df.groupBy("student_id", "course_idea_id").agg(
                count("course_id").alias("attempts"),
                avg("percentage").alias("avg_score"),
                min("percentage").alias("min_score"),
                max("percentage").alias("max_score"),
                avg("question_hardness").alias("avg_attempted_hardness")
            )
            
            # Add student-level features efficiently
            student_features = df.groupBy("student_id").agg(
                count("course_id").alias("total_exams"),
                avg("percentage").alias("overall_avg_score"),
                countDistinct("course_idea_id").alias("unique_course_ideas_attempted")
            )
            
            # Optimized join
            final_features = features_df.join(
                student_features,
                on="student_id",
                how="inner"  # Using inner join for better performance
            )
            
            # Add computed features
            final_features = final_features.withColumn(
                "score_range", 
                col("max_score") - col("min_score")
            ).withColumn(
                "performance_consistency",
                when(col("attempts") > 1, 1.0 - (col("score_range") / 100.0)).otherwise(1.0)
            )
            
            return final_features
            
        except Exception as e:
            logger.error(f"Error calculating optimized features: {str(e)}")
            return df
    
    def get_processing_stats(self) -> Dict[str, any]:
        """Get processing statistics"""
        cache_stats = {
            "total_cached_items": len(self.cache),
            "cache_ttl_seconds": self.cache_ttl
        }
        
        spark_stats = {}
        if self.spark:
            try:
                spark_context = self.spark.sparkContext
                spark_stats = {
                    "app_name": spark_context.appName,
                    "master": spark_context.master,
                    "executor_memory": self.spark.conf.get("spark.executor.memory"),
                    "executor_cores": self.spark.conf.get("spark.executor.cores"),
                    "active_jobs": len(spark_context.statusTracker().getActiveJobIds())
                }
            except Exception as e:
                logger.debug(f"Could not get Spark stats: {e}")
        
        return {
            "cache_stats": cache_stats,
            "spark_stats": spark_stats,
            "neo4j_cache_stats": self.neo4j_client.get_cache_stats()
        }
    
    def clear_cache(self):
        """Clear all caches"""
        self.cache.clear()
        self.neo4j_client.clear_cache()
        logger.info("All processing caches cleared")
    
    def stop(self):
        """Stop Spark session and clean up"""
        try:
            if self.spark:
                self.spark.stop()
            self.clear_cache()
            if self.neo4j_client:
                self.neo4j_client.close()
            logger.info("Optimized Spark session stopped and resources cleaned up")
        except Exception as e:
            logger.error(f"Error stopping Spark session: {str(e)}")


# Export the optimized processor
__all__ = ["OptimizedSparkProcessor"]
