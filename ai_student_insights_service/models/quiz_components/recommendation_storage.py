"""
Recommendation Storage Component

Handles storage and retrieval of quiz recommendations.
"""

import json
from typing import Dict, Optional, Any, List
from datetime import datetime
from loguru import logger

from services.neo4j_client import Neo4jClient


class RecommendationStorage:
    """
    Manages storage and retrieval of quiz recommendations
    """
    
    def __init__(self):
        """Initialize the recommendation storage"""
        self.neo4j_client = Neo4jClient()
        logger.info("RecommendationStorage initialized")
    
    def store_recommendation(self, recommendation_id: str, data: Dict[str, Any]):
        """
        Store recommendation for future reference
        
        Args:
            recommendation_id: Unique recommendation identifier
            data: Recommendation data to store
        """
        try:
            with self.neo4j_client.driver.session() as session:
                # Store in Neo4j
                query = """
                CREATE (r:QuizRecommendation {
                    id: $recommendation_id,
                    student_id: $student_id,
                    course_id: $course_id,
                    tenant_id: $tenant_id,
                    data: $data,
                    created_at: $timestamp
                })
                RETURN r
                """
                
                result = session.run(query, {
                    'recommendation_id': recommendation_id,
                    'student_id': data['student_id'],
                    'course_id': data['course_id'],
                    'tenant_id': data['tenant_id'],
                    'data': json.dumps(data),
                    'timestamp': datetime.now().isoformat()
                })
                
                if result.single():
                    logger.debug(f"Stored recommendation {recommendation_id}")
                else:
                    logger.error(f"Failed to store recommendation {recommendation_id}")
            
        except Exception as e:
            logger.error(f"Error storing recommendation: {str(e)}")
    
    def get_recommendation(self, recommendation_id: str) -> Optional[Dict]:
        """
        Retrieve stored recommendation
        
        Args:
            recommendation_id: Recommendation ID to retrieve
            
        Returns:
            Recommendation data or None if not found
        """
        try:
            with self.neo4j_client.driver.session() as session:
                query = """
                MATCH (r:QuizRecommendation {id: $recommendation_id})
                RETURN r.data as data
                """
                
                result = session.run(query, {
                    'recommendation_id': recommendation_id
                })
                
                record = result.single()
                if record:
                    return json.loads(record['data'])
                
                return None
                
        except Exception as e:
            logger.error(f"Error retrieving recommendation: {str(e)}")
            return None
    
    def get_student_recommendations(self, student_id: str, tenant_id: str, 
                                   limit: int = 10) -> List[Dict]:
        """
        Get recommendation history for a student
        
        Args:
            student_id: Student ID
            tenant_id: Tenant ID
            limit: Maximum number of recommendations to return
            
        Returns:
            List of recommendation summaries
        """
        try:
            with self.neo4j_client.driver.session() as session:
                query = """
                MATCH (r:QuizRecommendation {student_id: $student_id, tenant_id: $tenant_id})
                RETURN r.id as recommendation_id, r.course_id as course_id, 
                       r.created_at as created_at, r.data as data
                ORDER BY r.created_at DESC
                LIMIT $limit
                """
                
                result = session.run(query, {
                    'student_id': student_id,
                    'tenant_id': tenant_id,
                    'limit': limit
                })
                
                recommendations = []
                for record in result:
                    try:
                        data = json.loads(record['data'])
                        recommendations.append({
                            'recommendation_id': record['recommendation_id'],
                            'course_id': record['course_id'],
                            'created_at': record['created_at'],
                            'num_questions': len(data.get('questions', [])),
                            'primary_purpose': data.get('objectives', {}).get('primary_purpose', 'unknown')
                        })
                    except json.JSONDecodeError as e:
                        logger.error(f"Error parsing recommendation data: {e}")
                        continue
                
                return recommendations
                
        except Exception as e:
            logger.error(f"Error getting student recommendations: {str(e)}")
            return []
    
    def get_course_recommendations(self, course_id: str, tenant_id: str, 
                                  limit: int = 50) -> List[Dict]:
        """
        Get recommendations for a specific course
        
        Args:
            course_id: Course ID
            tenant_id: Tenant ID
            limit: Maximum number of recommendations to return
            
        Returns:
            List of recommendation summaries
        """
        try:
            query = """
            MATCH (r:QuizRecommendation {course_id: $course_id, tenant_id: $tenant_id})
            RETURN r.id as recommendation_id, r.student_id as student_id,
                   r.created_at as created_at, r.data as data
            ORDER BY r.created_at DESC
            LIMIT $limit
            """
            
            result = self.neo4j_client.execute_query(query, {
                'course_id': course_id,
                'tenant_id': tenant_id,
                'limit': limit
            })
            
            recommendations = []
            for row in result:
                data = json.loads(row['data'])
                recommendations.append({
                    'recommendation_id': row['recommendation_id'],
                    'student_id': row['student_id'],
                    'created_at': row['created_at'],
                    'num_questions': len(data.get('questions', [])),
                    'primary_purpose': data.get('objectives', {}).get('primary_purpose', 'unknown')
                })
            
            return recommendations
            
        except Exception as e:
            logger.error(f"Error getting course recommendations: {str(e)}")
            return []
    
    def get_tenant_recommendations(self, tenant_id: str, limit: int = 50, 
                                  offset: int = 0, course_id: Optional[str] = None,
                                  date_from: Optional[str] = None, 
                                  date_to: Optional[str] = None) -> Dict[str, Any]:
        """
        Get all recommendations for a specific tenant with pagination and filtering
        
        Args:
            tenant_id: Tenant ID
            limit: Maximum number of recommendations to return (1-100)
            offset: Number of recommendations to skip for pagination
            course_id: Optional course ID to filter by
            date_from: Optional start date filter (ISO format)
            date_to: Optional end date filter (ISO format)
            
        Returns:
            Dictionary containing recommendations list and pagination metadata
        """
        try:
            with self.neo4j_client.driver.session() as session:
                # Build query with optional filters
                base_query = "MATCH (r:QuizRecommendation {tenant_id: $tenant_id})"
                where_conditions = []
                params = {'tenant_id': tenant_id, 'limit': limit, 'offset': offset}
                
                # Add course filter if provided
                if course_id:
                    where_conditions.append("r.course_id = $course_id")
                    params['course_id'] = course_id
                
                # Add date filters if provided
                if date_from:
                    where_conditions.append("r.created_at >= $date_from")
                    params['date_from'] = date_from
                
                if date_to:
                    where_conditions.append("r.created_at <= $date_to")
                    params['date_to'] = date_to
                
                # Construct complete query
                if where_conditions:
                    query = f"{base_query} WHERE {' AND '.join(where_conditions)}"
                else:
                    query = base_query
                
                # First get total count for pagination metadata
                count_query = f"{query} RETURN count(r) as total_count"
                count_result = session.run(count_query, params)
                total_count = count_result.single()['total_count']
                
                # Get paginated recommendations
                data_query = f"""{query}
                RETURN r.id as recommendation_id, r.student_id as student_id,
                       r.course_id as course_id, r.created_at as created_at, 
                       r.data as data
                ORDER BY r.created_at DESC
                SKIP $offset
                LIMIT $limit
                """
                
                result = session.run(data_query, params)
                
                recommendations = []
                for record in result:
                    try:
                        data = json.loads(record['data'])
                        
                        # Calculate estimated completion time
                        num_questions = len(data.get('questions', []))
                        estimated_time = data.get('estimated_completion_time_minutes', num_questions * 2)
                        
                        recommendations.append({
                            'recommendation_id': record['recommendation_id'],
                            'student_id': record['student_id'],
                            'course_id': record['course_id'],
                            'created_at': record['created_at'],
                            'num_questions': num_questions,
                            'primary_purpose': data.get('objectives', {}).get('primary_purpose', 'unknown'),
                            'estimated_completion_time': estimated_time,
                            'focus_areas': data.get('focus_areas', []),
                            'difficulty_level': data.get('difficulty_level', 'medium')
                        })
                    except json.JSONDecodeError as e:
                        logger.error(f"Error parsing recommendation data: {e}")
                        continue
                
                # Build pagination metadata
                pagination = {
                    'limit': limit,
                    'offset': offset,
                    'total_count': total_count,
                    'has_next': (offset + limit) < total_count,
                    'has_previous': offset > 0,
                    'next_offset': offset + limit if (offset + limit) < total_count else None,
                    'previous_offset': max(0, offset - limit) if offset > 0 else None
                }
                
                # Build filters applied metadata
                filters_applied = {
                    'tenant_id': tenant_id,
                    'course_id': course_id,
                    'date_from': date_from,
                    'date_to': date_to
                }
                
                return {
                    'recommendations': recommendations,
                    'pagination': pagination,
                    'filters_applied': filters_applied,
                    'total_count': total_count
                }
                
        except Exception as e:
            logger.error(f"Error getting tenant recommendations: {str(e)}")
            return {
                'recommendations': [],
                'pagination': {
                    'limit': limit,
                    'offset': offset,
                    'total_count': 0,
                    'has_next': False,
                    'has_previous': False,
                    'next_offset': None,
                    'previous_offset': None
                },
                'filters_applied': {
                    'tenant_id': tenant_id,
                    'course_id': course_id,
                    'date_from': date_from,
                    'date_to': date_to
                },
                'total_count': 0,
                'error': str(e)
            }
    
    def delete_recommendation(self, recommendation_id: str) -> bool:
        """
        Delete a stored recommendation
        
        Args:
            recommendation_id: Recommendation ID to delete
            
        Returns:
            True if deleted successfully, False otherwise
        """
        try:
            query = """
            MATCH (r:QuizRecommendation {id: $recommendation_id})
            DELETE r
            RETURN count(r) as deleted_count
            """
            
            result = self.neo4j_client.execute_query(query, {
                'recommendation_id': recommendation_id
            })
            
            deleted_count = result[0]['deleted_count'] if result else 0
            
            if deleted_count > 0:
                logger.debug(f"Deleted recommendation {recommendation_id}")
                return True
            else:
                logger.warning(f"Recommendation {recommendation_id} not found for deletion")
                return False
                
        except Exception as e:
            logger.error(f"Error deleting recommendation: {str(e)}")
            return False
    
    def cleanup_old_recommendations(self, days_old: int = 30) -> int:
        """
        Clean up recommendations older than specified days
        
        Args:
            days_old: Number of days after which recommendations should be deleted
            
        Returns:
            Number of recommendations deleted
        """
        try:
            from datetime import timedelta
            
            cutoff_date = (datetime.now() - timedelta(days=days_old)).isoformat()
            
            query = """
            MATCH (r:QuizRecommendation)
            WHERE r.created_at < $cutoff_date
            DELETE r
            RETURN count(r) as deleted_count
            """
            
            result = self.neo4j_client.execute_query(query, {
                'cutoff_date': cutoff_date
            })
            
            deleted_count = result[0]['deleted_count'] if result else 0
            
            if deleted_count > 0:
                logger.info(f"Cleaned up {deleted_count} old recommendations")
            
            return deleted_count
            
        except Exception as e:
            logger.error(f"Error cleaning up old recommendations: {str(e)}")
            return 0
    
    def get_recommendation_stats(self, tenant_id: str, course_id: Optional[str] = None) -> Dict[str, Any]:
        """
        Get statistics about recommendations
        
        Args:
            tenant_id: Tenant ID
            course_id: Optional course ID to filter by
            
        Returns:
            Dictionary with recommendation statistics
        """
        try:
            with self.neo4j_client.driver.session() as session:
                if course_id:
                    query = """
                    MATCH (r:QuizRecommendation {tenant_id: $tenant_id, course_id: $course_id})
                    RETURN count(r) as total_recommendations,
                           count(DISTINCT r.student_id) as unique_students,
                           min(r.created_at) as earliest_recommendation,
                           max(r.created_at) as latest_recommendation
                    """
                    params = {'tenant_id': tenant_id, 'course_id': course_id}
                else:
                    query = """
                    MATCH (r:QuizRecommendation {tenant_id: $tenant_id})
                    RETURN count(r) as total_recommendations,
                           count(DISTINCT r.student_id) as unique_students,
                           count(DISTINCT r.course_id) as unique_courses,
                           min(r.created_at) as earliest_recommendation,
                           max(r.created_at) as latest_recommendation
                    """
                    params = {'tenant_id': tenant_id}
                
                result = session.run(query, params)
                record = result.single()
                
                if record:
                    return {
                        'total_recommendations': record['total_recommendations'],
                        'unique_students': record['unique_students'],
                        'unique_courses': record.get('unique_courses', 1 if course_id else 0),
                        'earliest_recommendation': record['earliest_recommendation'],
                        'latest_recommendation': record['latest_recommendation'],
                        'course_id': course_id,
                        'tenant_id': tenant_id
                    }
                else:
                    return {
                        'total_recommendations': 0,
                        'unique_students': 0,
                        'unique_courses': 0,
                        'earliest_recommendation': None,
                        'latest_recommendation': None,
                        'course_id': course_id,
                        'tenant_id': tenant_id
                    }
                    
        except Exception as e:
            logger.error(f"Error getting recommendation stats: {str(e)}")
            return {
                'total_recommendations': 0,
                'unique_students': 0,
                'unique_courses': 0,
                'earliest_recommendation': None,
                'latest_recommendation': None,
                'course_id': course_id,
                'tenant_id': tenant_id,
                'error': str(e)
            }


# Export the class
__all__ = ["RecommendationStorage"]
