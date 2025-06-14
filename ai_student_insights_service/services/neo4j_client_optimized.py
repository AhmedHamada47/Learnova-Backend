"""
Optimized Neo4j Client Service for High Performance Data Retrieval

This optimized version addresses major performance bottlenecks in the original client:
1. Pagination for large datasets
2. Query optimization with proper indexing
3. Reduced memory usage
4. Connection pooling optimization
5. Caching for repeated queries
"""

from typing import Dict, List, Optional, Any
from neo4j import GraphDatabase
from neo4j.exceptions import Neo4jError, ServiceUnavailable
from loguru import logger
import time
from datetime import datetime, timedelta
import json
import hashlib
from functools import lru_cache

from config.config import settings


class OptimizedNeo4jClient:
    """
    High-performance Neo4j client with optimizations for large datasets
    """

    def __init__(self):
        self.driver = None
        self.async_driver = None
        self.query_cache = {}
        self.cache_ttl = 300  # 5 minutes cache TTL
        self.initialize_driver()
        self._ensure_indexes()
        logger.info("OptimizedNeo4jClient initialized with performance optimizations")

    def initialize_driver(self):
        """Initialize Neo4j driver with optimized settings"""
        max_retries = 5
        retry_delay = 2

        for attempt in range(max_retries):
            try:
                # Optimized connection settings for performance
                self.driver = GraphDatabase.driver(
                    settings.neo4j.uri,
                    auth=(settings.neo4j.username, settings.neo4j.password),
                    max_connection_lifetime=3600,  # 1 hour
                    max_connection_pool_size=100,  # Increased from 50
                    connection_acquisition_timeout=30,  # 30 seconds
                    connection_timeout=20,  # 20 seconds
                    database=settings.neo4j.database
                )

                # Verify connection
                with self.driver.session() as session:
                    result = session.run("RETURN 1 as test")
                    if result.single()['test'] != 1:
                        raise Exception("Connection test failed")

                logger.info(f"Optimized Neo4j driver initialized successfully on attempt {attempt + 1}")
                return

            except Exception as e:
                logger.error(f"Neo4j connection attempt {attempt + 1}/{max_retries} failed: {str(e)}")
                if attempt < max_retries - 1:
                    time.sleep(retry_delay)
                else:
                    raise Exception(f"Neo4j connection failed after {max_retries} attempts: {str(e)}")

    def _ensure_indexes(self):
        """Create performance indexes for common queries"""
        indexes = [
            # Student performance indexes
            "CREATE INDEX IF NOT EXISTS FOR (s:Student) ON (s.tenant_id, s.user_id)",
            "CREATE INDEX IF NOT EXISTS FOR (s:Student) ON (s.tenant_id)",
            
            # Question and course idea indexes
            "CREATE INDEX IF NOT EXISTS FOR (q:Question) ON (q.tenant_id, q.question_id)",
            "CREATE INDEX IF NOT EXISTS FOR (ci:CourseIdea) ON (ci.tenant_id, ci.course_idea_id)",
            "CREATE INDEX IF NOT EXISTS FOR (ci:CourseIdea) ON (ci.course_id)",
            
            # Performance data indexes
            "CREATE INDEX IF NOT EXISTS FOR (p:Performance) ON (p.tenant_id, p.student_id)",
            "CREATE INDEX IF NOT EXISTS FOR (sa:StudentAnswer) ON (sa.tenant_id, sa.student_id)",
            
            # Relationship indexes
            "CREATE INDEX IF NOT EXISTS FOR ()-[r:ANSWERED]-() ON (r.is_correct)",
            "CREATE INDEX IF NOT EXISTS FOR ()-[r:BELONGS_TO]-() ON ()",
        ]

        with self.driver.session() as session:
            for index in indexes:
                try:
                    session.run(index)
                    logger.debug(f"Ensured index: {index[:50]}...")
                except Neo4jError as e:
                    if "already exists" not in str(e).lower():
                        logger.warning(f"Index creation warning: {str(e)}")

    def _get_cache_key(self, query: str, params: Dict[str, Any]) -> str:
        """Generate cache key for query and parameters"""
        combined = f"{query}{json.dumps(params, sort_keys=True)}"
        return hashlib.md5(combined.encode()).hexdigest()

    def _is_cache_valid(self, timestamp: datetime) -> bool:
        """Check if cache entry is still valid"""
        return datetime.now() - timestamp < timedelta(seconds=self.cache_ttl)

    def get_all_students_performance_optimized(
        self, 
        tenant_id: str, 
        course_id: Optional[str] = None,
        limit: int = 1000,
        offset: int = 0,
        use_cache: bool = True
    ) -> List[Dict[str, Any]]:
        """
        Optimized version of get_all_students_performance with pagination and caching
        
        Args:
            tenant_id: Tenant ID
            course_id: Optional course filter
            limit: Maximum number of students to return
            offset: Number of students to skip
            use_cache: Whether to use caching
            
        Returns:
            List of student performance data
        """
        # Generate cache key
        cache_key = self._get_cache_key(
            "student_performance", 
            {"tenant_id": tenant_id, "course_id": course_id, "limit": limit, "offset": offset}
        )
        
        # Check cache first
        if use_cache and cache_key in self.query_cache:
            cached_data, timestamp = self.query_cache[cache_key]
            if self._is_cache_valid(timestamp):
                logger.debug(f"Returning cached performance data for tenant {tenant_id}")
                return cached_data

        try:
            with self.driver.session() as session:
                # Optimized query with pagination and reduced complexity
                course_filter = ""
                params = {
                    "tenant_id": str(tenant_id),
                    "limit": limit,
                    "offset": offset
                }
                
                if course_id:
                    course_filter = "AND ci.course_id = $course_id"
                    params["course_id"] = str(course_id)
                
                # Simplified query focusing on essential data only
                query = f"""
                MATCH (s:Student {{tenant_id: $tenant_id}})
                MATCH (s)-[:ANSWERED]->(q:Question)-[:BELONGS_TO]->(ci:CourseIdea)
                {course_filter}
                WITH s.user_id as student_id,
                     ci.course_idea_id as course_idea_id,
                     ci.name as course_idea_name,
                     ci.course_id as course_id,
                     q.question_id as question_id
                ORDER BY student_id, course_idea_id
                SKIP $offset
                LIMIT $limit
                
                // Aggregate performance data efficiently
                WITH student_id,
                     collect(DISTINCT {{
                         course_idea_id: course_idea_id,
                         course_idea_name: course_idea_name,
                         course_id: course_id
                     }}) as course_ideas
                
                // Get answer statistics for each student-course_idea pair
                UNWIND course_ideas as ci_data
                MATCH (s:Student {{tenant_id: $tenant_id, user_id: student_id}})
                OPTIONAL MATCH (s)-[ans:ANSWERED]->(q:Question)-[:BELONGS_TO]->(idea:CourseIdea {{
                    tenant_id: $tenant_id, 
                    course_idea_id: ci_data.course_idea_id
                }})
                
                WITH student_id, ci_data,
                     count(ans) as total_answers,
                     sum(CASE WHEN ans.is_correct THEN 1 ELSE 0 END) as correct_answers
                WHERE total_answers > 0  // Only include students with actual answers
                
                RETURN student_id,
                       collect({{
                           course_idea_id: ci_data.course_idea_id,
                           course_idea_name: ci_data.course_idea_name,
                           course_id: ci_data.course_id,
                           percentage: CASE WHEN total_answers > 0 
                                      THEN (correct_answers * 100.0) / total_answers 
                                      ELSE 0.0 END,
                           total_answers: total_answers,
                           question_hardness: 1,  // Default hardness for compatibility
                           exam_id: null
                       }}) as performance_data
                """
                
                result = session.run(query, **params)
                data = [dict(record) for record in result]
                
                # Cache the result
                if use_cache:
                    self.query_cache[cache_key] = (data, datetime.now())
                
                logger.info(f"Retrieved {len(data)} student performance records for tenant {tenant_id} (optimized)")
                return data

        except Exception as e:
            logger.error(f"Error in optimized student performance query: {str(e)}")
            return []

    def get_students_performance_summary(self, tenant_id: str, course_id: Optional[str] = None) -> Dict[str, Any]:
        """
        Get a quick summary of student performance without detailed data
        
        Returns:
            Summary statistics for quick analysis
        """
        try:
            with self.driver.session() as session:
                course_filter = ""
                params = {"tenant_id": str(tenant_id)}
                
                if course_id:
                    course_filter = "AND ci.course_id = $course_id"
                    params["course_id"] = str(course_id)
                
                query = f"""
                MATCH (s:Student {{tenant_id: $tenant_id}})
                MATCH (s)-[ans:ANSWERED]->(q:Question)-[:BELONGS_TO]->(ci:CourseIdea)
                {course_filter}
                
                WITH count(DISTINCT s) as total_students,
                     count(ans) as total_answers,
                     sum(CASE WHEN ans.is_correct THEN 1 ELSE 0 END) as correct_answers,
                     count(DISTINCT ci.course_idea_id) as unique_course_ideas
                
                RETURN total_students,
                       total_answers,
                       correct_answers,
                       unique_course_ideas,
                       CASE WHEN total_answers > 0 
                            THEN (correct_answers * 100.0) / total_answers 
                            ELSE 0.0 END as overall_accuracy
                """
                
                result = session.run(query, **params)
                record = result.single()
                
                if record:
                    return {
                        "total_students": record["total_students"],
                        "total_answers": record["total_answers"],
                        "correct_answers": record["correct_answers"],
                        "unique_course_ideas": record["unique_course_ideas"],
                        "overall_accuracy": record["overall_accuracy"]
                    }
                
                return {
                    "total_students": 0,
                    "total_answers": 0,
                    "correct_answers": 0,
                    "unique_course_ideas": 0,
                    "overall_accuracy": 0.0
                }

        except Exception as e:
            logger.error(f"Error getting performance summary: {str(e)}")
            return {
                "total_students": 0,
                "total_answers": 0,
                "correct_answers": 0,
                "unique_course_ideas": 0,
                "overall_accuracy": 0.0
            }

    def batch_get_student_performance(
        self, 
        tenant_id: str, 
        student_ids: List[str],
        course_id: Optional[str] = None
    ) -> Dict[str, Dict[str, Any]]:
        """
        Get performance data for specific students in batch
        
        Args:
            tenant_id: Tenant ID
            student_ids: List of student IDs
            course_id: Optional course filter
            
        Returns:
            Dictionary mapping student_id to performance data
        """
        if not student_ids:
            return {}
        
        try:
            with self.driver.session() as session:
                course_filter = ""
                params = {
                    "tenant_id": str(tenant_id),
                    "student_ids": [str(sid) for sid in student_ids]
                }
                
                if course_id:
                    course_filter = "AND ci.course_id = $course_id"
                    params["course_id"] = str(course_id)
                
                query = f"""
                MATCH (s:Student {{tenant_id: $tenant_id}})
                WHERE s.user_id IN $student_ids
                MATCH (s)-[ans:ANSWERED]->(q:Question)-[:BELONGS_TO]->(ci:CourseIdea)
                {course_filter}
                
                WITH s.user_id as student_id,
                     ci.course_idea_id as course_idea_id,
                     ci.name as course_idea_name,
                     ci.course_id as course_id,
                     count(ans) as total_answers,
                     sum(CASE WHEN ans.is_correct THEN 1 ELSE 0 END) as correct_answers
                WHERE total_answers > 0
                
                RETURN student_id,
                       collect({{
                           course_idea_id: course_idea_id,
                           course_idea_name: course_idea_name,
                           course_id: course_id,
                           percentage: (correct_answers * 100.0) / total_answers,
                           total_answers: total_answers,
                           question_hardness: 1,
                           exam_id: null
                       }}) as performance_data
                """
                
                result = session.run(query, **params)
                
                student_data = {}
                for record in result:
                    student_data[record["student_id"]] = {
                        "student_id": record["student_id"],
                        "performance_data": record["performance_data"]
                    }
                
                logger.info(f"Retrieved batch performance data for {len(student_data)} students")
                return student_data

        except Exception as e:
            logger.error(f"Error in batch student performance query: {str(e)}")
            return {}

    def clear_cache(self):
        """Clear the query cache"""
        self.query_cache.clear()
        logger.info("Neo4j query cache cleared")

    def get_cache_stats(self) -> Dict[str, Any]:
        """Get cache statistics"""
        valid_entries = sum(1 for _, (_, timestamp) in self.query_cache.items() 
                           if self._is_cache_valid(timestamp))
        
        return {
            "total_entries": len(self.query_cache),
            "valid_entries": valid_entries,
            "expired_entries": len(self.query_cache) - valid_entries,
            "cache_ttl_seconds": self.cache_ttl
        }

    def close(self):
        """Close database connections"""
        if self.driver:
            self.driver.close()
        if self.async_driver:
            self.async_driver.close()
        self.clear_cache()


# Export the optimized client
__all__ = ["OptimizedNeo4jClient"]
