# GP-ESS Learning Analytics API Documentation

## Overview
The GP-ESS Learning Analytics service provides machine learning-powered insights for educational platforms. It includes student weakness identification, quiz recommendations, and performance analytics.

**Base URL**: `http://localhost:8000`

---

## Authentication
All endpoints are currently open (no authentication required for testing). In production, you would implement authentication middleware.

---

## Main API Service Endpoints

### 1. Health Check
Get service health status and component availability.

**URL**: `/health`  
**Method**: `GET`  
**Headers**: `Content-Type: application/json`

**Response Example**:
```json
{
  "status": "healthy",
  "minio_available": true,
  "neo4j_available": true,
  "timestamp": 1698765432.123
}
```

---

### 2. Root Endpoint
Get basic service information.

**URL**: `/`  
**Method**: `GET`

**Response Example**:
```json
{
  "message": "Student Weakness Identifier API running"
}
```

---

### 3. Process Student Data
Process and store student data (course ideas, questions, student answers) in Neo4j.

**URL**: `/api/process-data`  
**Method**: `POST`  
**Headers**: `Content-Type: application/json`

**Request Body**:
```json
{
  "tenant_id": "tenant_001",
  "course_ideas": [
    {
      "id": "math_algebra_001",
      "name": "Basic Algebra",
      "course_id": "math_101"
    }
  ],
  "questions": [
    {
      "id": "q_001",
      "course_idea_id": "math_algebra_001",
      "name": "Solve for x",
      "text": "Solve: 2x + 5 = 13",
      "hardness": "2",
      "type": "MultipleChoice"
    }
  ],
  "student_answers": [
    {
      "student_id": "student_001",
      "question_id": "q_001",
      "is_correct": true,
      "time_taken_to_answer": 45,
      "online_passed_exam_id": "exam_001",
      "student_awarded_mark": 1.0,
      "max_question_mark": 1.0
    }
  ]
}
```

**Response Example**:
```json
{
  "status": "success",
  "tenant_id": "tenant_001",
  "processed_count": 3,
  "message": "Successfully processed 3 items"
}
```

---

### 4. Identify Student Weaknesses
Analyze student performance data and identify weakness patterns using machine learning.

**URL**: `/api/identify-weaknesses`  
**Method**: `POST`  
**Headers**: `Content-Type: application/json`

**Request Body**:
```json
{
  "tenant_id": "tenant_001",
  "performance_data": [
    {
      "student_id": "student_001",
      "course_idea_id": "math_algebra_001",
      "course_idea_name": "Basic Algebra",
      "correct_answers": 7,
      "total_answers": 10,
      "avg_time_taken": 65.5
    },
    {
      "student_id": "student_001",
      "course_idea_id": "math_geometry_001",
      "course_idea_name": "Basic Geometry",
      "correct_answers": 4,
      "total_answers": 10,
      "avg_time_taken": 120.3
    }
  ]
}
```

**Response Example**:
```json
{
  "status": "success",
  "tenant_id": "tenant_001",
  "patterns": [
    {
      "pattern_id": "wp-2-a7b3c9d8",
      "cluster": 2,
      "student_ids": ["student_001", "student_002", "student_003"],
      "student_count": 3,
      "weak_course_ideas": ["math_geometry_001"],
      "weak_features": [
        {
          "course_idea_id": "math_geometry_001",
          "course_idea_name": "Basic Geometry",
          "feature_type": "accuracy",
          "weakness_score": -0.42
        }
      ],
      "severity": 7,
      "description": "Group of 3 students showing moderate difficulties with Basic Geometry",
      "recommendations": [
        "Provide targeted supplementary materials for these specific concepts",
        "Review these concepts in upcoming classes with additional examples"
      ]
    }
  ]
}
```

---

### 5. Get Weakness Patterns
Retrieve identified weakness patterns for a specific tenant.

**URL**: `/api/weakness-patterns/{tenant_id}`  
**Method**: `GET`  
**Path Parameters**: 
- `tenant_id` (string): The tenant identifier
**Query Parameters**: 
- `limit` (integer, optional): Maximum number of patterns to return (default: 10)

**Response Example**:
```json
{
  "status": "success",
  "tenant_id": "tenant_001",
  "patterns": [
    {
      "pattern_id": "wp-2-a7b3c9d8",
      "severity": 7,
      "description": "Group of 3 students showing moderate difficulties with Basic Geometry",
      "recommendations": [
        "Provide targeted supplementary materials",
        "Review these concepts in upcoming classes"
      ],
      "created_at": "2024-04-18T10:30:00Z",
      "student_ids": ["student_001", "student_002", "student_003"],
      "student_count": 3,
      "course_idea_ids": ["math_geometry_001"]
    }
  ]
}
```

---

## Quiz Recommendation API Endpoints

### 6. Generate Quiz Recommendation
Generate a personalized quiz recommendation for a student based on their weaknesses.

**URL**: `/api/quiz/recommendations`  
**Method**: `POST`  
**Headers**: `Content-Type: application/json`

**Request Body**:
```json
{
  "student_id": "student_001",
  "tenant_id": "tenant_001",
  "quiz_type": "practice",
  "parameters": {
    "target_duration_minutes": 25,
    "question_count": 6,
    "include_stretch_questions": true,
    "focus_areas": ["math_algebra_001"]
  }
}
```

**Response Example**:
```json
{
  "request_id": "qr-2024-04-18-abc123",
  "student_id": "student_001",
  "tenant_id": "tenant_001",
  "timestamp": "2024-04-18T10:30:00Z",
  "quiz_recommendation": {
    "title": "Personalized Quiz: Basic Algebra",
    "description": "Targeted practice on Basic Algebra with progressive difficulty",
    "estimated_duration_minutes": 22,
    "difficulty_level": "Adaptive",
    "target_concepts": [
      {
        "id": "math_algebra_001",
        "name": "Basic Algebra",
        "mastery_level": 0.65,
        "target_improvement": 0.15
      }
    ],
    "related_concepts": []
  },
  "recommended_questions": [
    {
      "question_id": "q_001",
      "order": 1,
      "concept_id": "math_algebra_001",
      "selection_reason": {
        "primary": "WEAKNESS_TARGETING",
        "description": "Directly addresses weakness in Basic Algebra",
        "predicted_success_rate": 0.7
      },
      "difficulty_for_student": "medium",
      "time_estimate_seconds": 120
    }
  ],
  "analytics": {
    "weakness_pattern_id": "wp-2-a7b3c9d8",
    "pattern_match_confidence": 0.8,
    "predicted_improvement": 0.15,
    "similar_students_count": 3,
    "recommended_study_time": 45
  }
}
```

---

### 7. Submit Quiz Results
Submit student quiz results and get follow-up recommendations.

**URL**: `/api/quiz/results`  
**Method**: `POST`  
**Headers**: `Content-Type: application/json`

**Request Body**:
```json
{
  "quiz_id": "qr-2024-04-18-abc123",
  "student_id": "student_001",
  "tenant_id": "tenant_001",
  "completed_at": "2024-04-18T11:00:00Z",
  "duration_seconds": 1320,
  "question_results": [
    {
      "question_id": "q_001",
      "student_answer": "x = 4",
      "is_correct": true,
      "time_taken_seconds": 65,
      "hints_used": 0
    },
    {
      "question_id": "q_002",
      "student_answer": "x = 5",
      "is_correct": false,
      "time_taken_seconds": 120,
      "hints_used": 1
    }
  ]
}
```

**Response Example**:
```json
{
  "request_id": "fr-2024-04-18-def456",
  "student_id": "student_001",
  "tenant_id": "tenant_001",
  "timestamp": "2024-04-18T11:00:00Z",
  "performance_summary": {
    "quiz_score": 0.5,
    "concept_performance": [
      {
        "concept_id": "math_algebra_001",
        "success_rate": 0.5,
        "mastery_change": 0.0
      }
    ],
    "time_analysis": {
      "total_time": 185,
      "average_per_question": 93
    }
  },
  "follow_up_recommendations": {
    "immediate_actions": [
      {
        "type": "practice",
        "focus_concept": "math_algebra_001",
        "question_count": 5,
        "estimated_duration_minutes": 15,
        "priority": "high"
      }
    ],
    "next_quiz_focus": "math_algebra_001",
    "instructor_alert": false
  }
}
```

---

### 8. Get Quiz Details
Retrieve details of a specific quiz by its ID.

**URL**: `/api/quiz/{quiz_id}`  
**Method**: `GET`  
**Path Parameters**: 
- `quiz_id` (string): The quiz identifier
**Query Parameters**: 
- `tenant_id` (string): The tenant identifier

**Response Example**:
```json
{
  "id": "qr-2024-04-18-abc123",
  "title": "Personalized Quiz: Basic Algebra",
  "description": "Targeted practice on Basic Algebra with progressive difficulty",
  "estimated_duration_minutes": 22,
  "difficulty_level": "Adaptive",
  "status": "recommended",
  "created_at": "2024-04-18T10:30:00Z",
  "questions": [
    {
      "question_id": "q_001",
      "order": 1,
      "difficulty_for_student": "medium",
      "selection_reason": {
        "primary": "WEAKNESS_TARGETING",
        "description": "Directly addresses weakness in Basic Algebra"
      },
      "time_estimate_seconds": 120
    }
  ]
}
```

---

### 9. Get Student Quizzes
Retrieve all quizzes for a specific student.

**URL**: `/api/quiz/student/{student_id}`  
**Method**: `GET`  
**Path Parameters**: 
- `student_id` (string): The student identifier
**Query Parameters**: 
- `tenant_id` (string): The tenant identifier
- `status` (string, optional): Filter by quiz status (recommended, started, completed)
- `limit` (integer, optional): Maximum number of quizzes to return (default: 10)

**Response Example**:
```json
[
  {
    "id": "qr-2024-04-18-abc123",
    "title": "Personalized Quiz: Basic Algebra",
    "description": "Targeted practice on Basic Algebra with progressive difficulty",
    "estimated_duration_minutes": 22,
    "difficulty_level": "Adaptive",
    "status": "completed",
    "created_at": "2024-04-18T10:30:00Z"
  }
]
```

---

## Error Responses

All endpoints return standard HTTP status codes and error responses:

**400 Bad Request**:
```json
{
  "detail": "Invalid request parameters"
}
```

**404 Not Found**:
```json
{
  "detail": "Resource not found"
}
```

**500 Internal Server Error**:
```json
{
  "detail": "Internal server error"
}
```

**503 Service Unavailable**:
```json
{
  "detail": "Neo4j service unavailable"
}
```

---

## Data Models

### Student Answer
```json
{
  "student_id": "string",
  "question_id": "string", 
  "is_correct": "boolean",
  "time_taken_to_answer": "integer (optional)",
  "online_passed_exam_id": "string (optional)",
  "student_awarded_mark": "float (optional)",
  "max_question_mark": "float (optional)"
}
```

### Course Idea
```json
{
  "id": "string",
  "name": "string",
  "course_id": "string (optional)"
}
```

### Question
```json
{
  "id": "string",
  "course_idea_id": "string",
  "name": "string (optional)",
  "text": "string (optional)",
  "hardness": "string (optional)",
  "type": "string (optional)"
}
```

### Performance Data
```json
{
  "student_id": "string",
  "course_idea_id": "string",
  "course_idea_name": "string",
  "correct_answers": "integer",
  "total_answers": "integer",
  "avg_time_taken": "float (optional)"
}
```

---

## Usage Examples

### Python Example
```python
import requests

# Generate quiz recommendation
url = "http://localhost:8000/api/quiz/recommendations"
data = {
    "student_id": "student_001",
    "tenant_id": "tenant_001",
    "parameters": {
        "question_count": 5,
        "target_duration_minutes": 20
    }
}

response = requests.post(url, json=data)
quiz_recommendation = response.json()
print(quiz_recommendation)
```

### JavaScript Example
```javascript
// Submit quiz results
const url = 'http://localhost:8000/api/quiz/results';
const data = {
    quiz_id: 'qr-2024-04-18-abc123',
    student_id: 'student_001',
    tenant_id: 'tenant_001',
    completed_at: new Date().toISOString(),
    duration_seconds: 1200,
    question_results: [
        {
            question_id: 'q_001',
            student_answer: 'x = 4',
            is_correct: true,
            time_taken_seconds: 60
        }
    ]
};

fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
})
.then(response => response.json())
.then(data => console.log(data));
```

---

## Notes

1. **Tenant Isolation**: All data is isolated by `tenant_id` to support multi-tenancy
2. **Machine Learning**: The weakness identification uses clustering algorithms to group students with similar performance patterns
3. **Real-time Processing**: Student answers are processed in real-time through Kafka CDC
4. **Graph Database**: Neo4j is used to store relationships between students, concepts, and questions
5. **Personalization**: Quiz recommendations are tailored based on individual student weaknesses and learning patterns