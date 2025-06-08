# AI Student Insights Service - API Documentation

## Overview

The AI Student Insights Service provides intelligent educational analytics through RESTful APIs. The service uses machine learning to identify student weakness patterns and generate personalized quiz recommendations.

## Base URL

```
http://localhost:8001/api/v1
```

## Authentication

Currently, the service operates without authentication in development mode. In production, implement proper authentication middleware.

## Content Type

All requests and responses use `application/json` content type.

## Multi-language Support

The API supports multiple languages through the `Accept-Language` header:
- `en` - English (default)
- `ar` - Arabic

Example:
```http
Accept-Language: ar,en;q=0.9
```

## Common Response Format

### Success Response
```json
{
  "status": "success",
  "data": { /* response data */ },
  "timestamp": "2024-01-01T12:00:00Z"
}
```

### Error Response
```json
{
  "error": "Error description",
  "message": "Detailed error message",
  "status_code": 400,
  "timestamp": "2024-01-01T12:00:00Z"
}
```

## Endpoints

### 1. Quiz Recommendations

#### Generate Quiz Recommendation
```http
POST /quiz/recommend
```

**Request Body:**
```json
{
  "student_id": "student_123",
  "course_id": "algebra101",
  "tenant_id": "1",
  "num_questions": 5,
  "allow_stretch": true,
  "time_limit_minutes": 20
}
```

**Response:**
```json
{
  "recommendation_id": "qr-abc123def456",
  "student_id": "student_123",
  "course_id": "algebra101",
  "questions": [
    {
      "question_id": "q_123",
      "course_idea_id": "linear_equations",
      "difficulty": 0.65,
      "purpose": "reinforcement",
      "estimated_time_seconds": 120
    }
  ],
  "estimated_completion_time_minutes": 8,
  "focus_areas": ["linear_equations"],
  "recommendation_reasoning": "This quiz reinforces your current knowledge...",
  "created_at": "2024-01-01T12:00:00Z"
}
```

#### Get Recommendation Explanation
```http
GET /quiz/explain/{recommendation_id}
```

**Response:**
```json
{
  "recommendation_id": "qr-abc123def456",
  "explanation_sections": {
    "selection_strategy": [
      "Balanced selection to reinforce current knowledge level"
    ],
    "difficulty_rationale": [
      "2 easy questions (40%) for confidence building"
    ],
    "learning_outcomes": [
      "Reinforce key concepts and skills"
    ]
  }
}
```

#### Get Tenant Quiz Recommendations
```http
GET /quiz/tenant/{tenant_id}/recommendations
```

**Query Parameters:**
- `limit` (integer, optional): Maximum recommendations to return (1-100, default: 50)
- `offset` (integer, optional): Skip recommendations for pagination (default: 0)
- `course_id` (string, optional): Filter by specific course
- `date_from` (string, optional): Start date filter (ISO format)
- `date_to` (string, optional): End date filter (ISO format)

**Response:**
```json
{
  "tenant_id": "1",
  "recommendations": [
    {
      "recommendation_id": "qr-123",
      "student_id": "45",
      "course_id": "2",
      "created_at": "2024-01-15T10:30:00",
      "num_questions": 5,
      "primary_purpose": "reinforcement",
      "estimated_completion_time": 15,
      "focus_areas": ["algebra", "equations"],
      "difficulty_level": "medium"
    }
  ],
  "pagination": {
    "limit": 50,
    "offset": 0,
    "total_count": 25,
    "has_next": false,
    "has_previous": false
  },
  "total_count": 25,
  "message": "Found 25 quiz recommendations for tenant"
}
```

### 2. Health & Monitoring

#### Health Check
```http
GET /health
```

**Response:**
```json
{
  "status": "healthy",
  "timestamp": "2024-01-01T12:00:00Z",
  "version": "1.0.0",
  "services": {
    "neo4j": "healthy",
    "minio": "healthy",
    "kafka": "healthy"
  }
}
```

## Testing with cURL

```bash
# Generate quiz recommendation
curl -X POST http://localhost:8001/api/v1/quiz/recommend \
  -H "Content-Type: application/json" \
  -d '{
    "student_id": "student_123",
    "course_id": "algebra101", 
    "tenant_id": "1",
    "num_questions": 5
  }'
```

## Error Codes

| Status Code | Description |
|-------------|-------------|
| 200 | Success |
| 400 | Bad Request |
| 404 | Not Found |
| 422 | Validation Error |
| 500 | Internal Server Error |

## Best Practices

1. Always include tenant_id for proper multi-tenant isolation
2. Use Accept-Language header for internationalized responses
3. Handle rate limiting with exponential backoff
4. Implement proper error handling for all status codes
