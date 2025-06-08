# 📚 Online Exam API Documentation

## 🔗 Base URL
```
https://your-domain.com/api/examination
```

## 🔐 Authentication
All endpoints require authentication using Laravel Sanctum Bearer token:

```http
Authorization: Bearer {your-api-token}
```

---

## 📋 API Endpoints

### 1. 📝 Get Exam Questions

**Endpoint:** `POST /online-exams/{exam}/questions`

Retrieves questions for an online exam based on the student's current exam status.

#### 📤 Request
```http
POST /api/examination/online-exams/1/questions
Authorization: Bearer your-token-here
Content-Type: application/json
```

#### 📥 Response Example
```json
{
  "success": true,
  "message": "Exam questions retrieved successfully",
  "data": {
    "exam_id": 1,
    "exam_name": "Mathematics Final Exam",
    "status": "start",
    "passed_exam_id": 123,
    "total_marks": 100,
    "duration_in_seconds": 3600,
    "questions": [
      {
        "id": 1,
        "student_answer_id": 456,
        "type": "MultipleChoice",
        "text": "What is 2 + 2?",
        "max_mark": 5,
        "choices": [
          {"id": 1, "text": "3", "order": 1},
          {"id": 2, "text": "4", "order": 2},
          {"id": 3, "text": "5", "order": 3},
          {"id": 4, "text": "6", "order": 4}
        ]
      },
      {
        "id": 2,
        "student_answer_id": 457,
        "type": "TrueFalse",
        "text": "The Earth is round.",
        "max_mark": 3,
        "choices": [
          {"id": 5, "text": "True", "order": 1},
          {"id": 6, "text": "False", "order": 2}
        ]
      },
      {
        "id": 3,
        "student_answer_id": 458,
        "type": "KeywordsEssay",
        "text": "Explain the theory of relativity in your own words.",
        "max_mark": 10,
        "choices": []
      }
    ],
    "exam_settings": {
      "show_correct_answers_directly": true,
      "show_explanation": false,
      "show_student_answers_after_finish": true,
      "show_correct_answers_after_finish": true
    }
  }
}
```

---

### 2. 📋 Get Exam Details (URL Parameter)

**Endpoint:** `GET /online-exams/{id}`

#### 📤 Request
```http
GET /api/examination/online-exams/1
Authorization: Bearer your-token-here
```

#### 📥 Response Example
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Mathematics Final Exam",
    "description": "Comprehensive mathematics exam covering all topics",
    "question_number": 20,
    "duration_in_seconds": 3600,
    "allowed_chances": 3,
    "min_percentage": 60,
    "is_published": true,
    "start_at": "2024-03-01 09:00:00",
    "end_at": "2024-03-01 12:00:00",
    "status": "start",
    "course": {
      "id": 1,
      "name": "Advanced Mathematics"
    },
    "education_level": {
      "id": 1,
      "name": "Grade 12"
    },
    "exam_category": {
      "id": 1,
      "name": "Final Exam"
    }
  }
}
```

---

### 3. 📋 Get Exam Details (Request Body)

**Endpoint:** `POST /online-exams`

#### 📤 Request
```http
POST /api/examination/online-exams
Authorization: Bearer your-token-here
Content-Type: application/json

{
  "id": 1
}
```

#### 📥 Response
Same as GET endpoint above.

---

### 4. ✍️ Submit Answer

**Endpoint:** `POST /submit-answer/{student_answer_id}`

Submit an answer for a specific question in an online exam.

---

## 📝 Question Types & Answer Formats

### 🔘 Multiple Choice Questions

#### 📤 Request Example
```http
POST /api/examination/submit-answer/456
Authorization: Bearer your-token-here
Content-Type: application/json

{
  "choice_id": 123
}
```

#### 📥 Response Example (Correct Answer)
```json
{
  "success": true,
  "message": "Answer submitted successfully",
  "data": {
    "success": true,
    "question_id": 1,
    "is_correct": true,
    "awarded_mark": 5.0,
    "max_mark": 5,
    "time_taken": 45,
    "feedback": {
      "message": "Correct answer!",
      "correct_choice": {
        "id": 123,
        "text": "Option A: 4"
      },
      "explanation": "2 + 2 equals 4, which is basic arithmetic."
    },
    "selected_choice": {
      "id": 123,
      "text": "Option A: 4",
      "is_correct": true
    },
    "progress": {
      "answered": 5,
      "total": 20,
      "percentage": 25.0
    }
  }
}
```

#### 📥 Response Example (Incorrect Answer)
```json
{
  "success": true,
  "message": "Answer submitted successfully",
  "data": {
    "success": true,
    "question_id": 1,
    "is_correct": false,
    "awarded_mark": 0.0,
    "max_mark": 5,
    "time_taken": 30,
    "feedback": {
      "message": "Incorrect answer",
      "correct_choice": {
        "id": 124,
        "text": "Option B: 4"
      },
      "explanation": "The correct answer is 4. You selected 3."
    },
    "selected_choice": {
      "id": 123,
      "text": "Option A: 3",
      "is_correct": false
    },
    "progress": {
      "answered": 5,
      "total": 20,
      "percentage": 25.0
    }
  }
}
```

---

### ✅ True/False Questions

#### 📤 Request Example
```http
POST /api/examination/submit-answer/457
Authorization: Bearer your-token-here
Content-Type: application/json

{
  "choice_id": 456
}
```

#### 📥 Response Example
```json
{
  "success": true,
  "message": "Answer submitted successfully",
  "data": {
    "success": true,
    "question_id": 2,
    "is_correct": true,
    "awarded_mark": 3.0,
    "max_mark": 3,
    "time_taken": 20,
    "feedback": {
      "message": "Correct answer!",
      "correct_choice": {
        "id": 456,
        "text": "True"
      }
    },
    "selected_choice": {
      "id": 456,
      "text": "True",
      "is_correct": true
    },
    "progress": {
      "answered": 6,
      "total": 20,
      "percentage": 30.0
    }
  }
}
```

---

### 📝 Keywords Essay Questions

#### 📤 Request Example
```http
POST /api/examination/submit-answer/458
Authorization: Bearer your-token-here
Content-Type: application/json

{
  "text": "The theory of relativity, developed by Albert Einstein, fundamentally changed our understanding of space, time, and gravity. It consists of two main parts: special relativity and general relativity. Special relativity deals with objects moving at constant velocities and introduced the famous equation E=mc². General relativity extends this to include acceleration and gravity, describing gravity not as a force but as a curvature of spacetime caused by mass and energy."
}
```

#### 📥 Response Example (Partial Credit)
```json
{
  "success": true,
  "message": "Answer submitted successfully",
  "data": {
    "success": true,
    "question_id": 3,
    "is_correct": true,
    "awarded_mark": 7.5,
    "max_mark": 10,
    "time_taken": 180,
    "feedback": {
      "message": "Partially correct (75%)"
    },
    "keywords_analysis": {
      "matched_keywords": ["relativity", "Einstein", "spacetime", "gravity", "special"],
      "total_keywords": 8,
      "match_percentage": 62.5
    },
    "progress": {
      "answered": 7,
      "total": 20,
      "percentage": 35.0
    }
  }
}
```

#### 📥 Response Example (No Feedback - Setting Disabled)
```json
{
  "success": true,
  "message": "Answer submitted successfully",
  "data": {
    "success": true,
    "question_id": 3,
    "is_correct": true,
    "awarded_mark": 7.5,
    "max_mark": 10,
    "time_taken": 180,
    "progress": {
      "answered": 7,
      "total": 20,
      "percentage": 35.0
    }
  }
}
```

---

## ❌ Error Responses

### 🚫 400 Bad Request
```json
{
  "success": false,
  "message": "Cannot submit answer at this time. Exam is not in progress",
  "data": {
    "current_status": "finished",
    "exam_id": 1
  }
}
```

### 🔒 403 Unauthorized
```json
{
  "success": false,
  "message": "You are not authorized to submit this answer"
}
```

### ⚠️ 422 Validation Error

#### Multiple Choice/True-False Validation Error
```json
{
  "success": false,
  "message": "Answer validation failed",
  "errors": {
    "choice_id": [
      "Please select an answer choice",
      "Selected answer choice not found for this question"
    ]
  }
}
```

#### Essay Validation Error
```json
{
  "success": false,
  "message": "Answer validation failed",
  "errors": {
    "text": [
      "Answer text must be at least 10 characters long",
      "Answer text cannot exceed 5000 characters"
    ]
  }
}
```

### 💥 500 Server Error
```json
{
  "success": false,
  "message": "An error occurred while submitting the answer",
  "error": "Database connection error"
}
```

---

## 📊 Status Codes

| Code | Description |
|------|-------------|
| `200` | ✅ Success |
| `400` | ❌ Bad Request (Invalid exam status, already answered) |
| `403` | 🔒 Forbidden (Unauthorized access) |
| `422` | ⚠️ Unprocessable Entity (Validation errors) |
| `500` | 💥 Internal Server Error |

---

## 🎯 Exam Status Values

| Status | Description |
|--------|-------------|
| `start` | 🚀 Student can start a new exam attempt |
| `retry` | 🔄 Student can retry after a failed attempt |
| `continue` | ▶️ Student has an active exam in progress |
| `revision` | 👁️ Student can review a completed exam |
| `unavailable` | 🚫 Exam is not available |

---

## ⏱️ Time Tracking

The system tracks precise timing for ML training:
- **First question**: Time since exam start
- **Subsequent questions**: Time since previous answer submission
- **Bounds**: Between 1 second and 1 hour maximum

---

## 🎛️ Feedback Settings

Feedback visibility is controlled by exam settings:
- `show_correct_answers_directly`: Shows immediate feedback after each answer
- `show_explanation`: Includes explanatory text with feedback
- `show_student_answers_after_finish`: Shows answers after exam completion
- `show_correct_answers_after_finish`: Shows correct answers after completion

---

## 🔄 Workflow Example

1. **Get Exam Details** → Check if exam is available
2. **Get Questions** → Start/continue exam session
3. **Submit Answers** → Submit each answer individually
4. **Progress Tracking** → Monitor completion via progress data
5. **Review** → Access completed exam if settings allow

---

## 🛠️ Integration Notes

- All endpoints use `application/json` content type
- Response times are optimized with N+1 query prevention
- Database transactions ensure data consistency
- Comprehensive error logging for debugging
- Cache invalidation maintains data consistency
- Rate limiting may apply to prevent abuse

---

## 🧪 Testing Examples

### Testing Multiple Choice Answer Submission

```bash
# Submit correct multiple choice answer
curl -X POST "https://your-domain.com/api/examination/submit-answer/456" \
  -H "Authorization: Bearer your-token" \
  -H "Content-Type: application/json" \
  -d '{
    "choice_id": 123
  }'
```

### Testing Essay Answer Submission

```bash
# Submit essay answer
curl -X POST "https://your-domain.com/api/examination/submit-answer/458" \
  -H "Authorization: Bearer your-token" \
  -H "Content-Type: application/json" \
  -d '{
    "text": "This is my detailed essay response explaining the concept with proper keywords and comprehensive analysis."
  }'
```

### Testing Get Questions

```bash
# Get exam questions
curl -X POST "https://your-domain.com/api/examination/online-exams/1/questions" \
  -H "Authorization: Bearer your-token" \
  -H "Content-Type: application/json"
```

---

## 📝 Implementation Notes

### Factory Pattern Implementation

The API uses factory patterns for:
- **Answer Validation**: Different validators for each question type
- **Answer Marking**: Automated scoring based on question type
- **Question Generation**: Dynamic question building with proper structure

### Performance Optimizations

- **Eager Loading**: Prevents N+1 queries with strategic relationship loading
- **Database Transactions**: Ensures atomic operations for answer submissions
- **Caching Layer**: Redis-based caching for frequently accessed data
- **Query Optimization**: Composite indexes for fast student answer lookups

### Security Features

- **Authorization Policies**: Granular permission checking per operation
- **Request Validation**: Dynamic validation rules based on question types
- **Rate Limiting**: Protection against abuse and automated submissions
- **Audit Logging**: Comprehensive logging for security and debugging

---

## 🚀 Best Practices

### For Frontend Integration

1. **Always check exam status** before allowing answer submission
2. **Validate answer format** client-side before API calls
3. **Handle all error scenarios** gracefully with user-friendly messages
4. **Implement progress indicators** using the progress data
5. **Cache exam settings** to control UI behavior

### For Mobile Applications

1. **Store questions locally** to handle connectivity issues
2. **Queue answer submissions** for offline scenarios
3. **Sync progress** when connectivity is restored
4. **Implement auto-save** for essay questions

### For Performance

1. **Batch API calls** when possible (though answers are submitted individually)
2. **Implement client-side caching** for static exam data
3. **Use compression** for large essay submissions
4. **Monitor response times** and implement timeouts

---

## 🔧 Troubleshooting

### Common Issues

| Issue | Cause | Solution |
|-------|-------|----------|
| 403 Forbidden | Invalid or expired token | Refresh authentication token |
| 400 Already Answered | Answer submitted twice | Check answer status before submission |
| 422 Validation Error | Invalid answer format | Verify request format matches question type |
| 500 Server Error | Database/server issues | Check server logs and retry |

### Debug Information

When reporting issues, include:
- Request payload and headers
- Response body and status code
- Student answer ID and question type
- Timestamp of the request
- User ID and exam session details

---

## 📋 Validation Rules

### Multiple Choice & True/False

```json
{
  "choice_id": {
    "required": true,
    "type": "integer",
    "minimum": 1,
    "exists": "choices table for this question"
  }
}
```

### Keywords Essay

```json
{
  "text": {
    "required": true,
    "type": "string",
    "minLength": 10,
    "maxLength": 5000
  }
}
```

---

## 🔄 State Management

### Exam Session States

```
[No Session] → start → [Active Session] → continue → [Completed]
                ↓                           ↓
            [Failed] → retry           [Revision Mode]
```

### Answer Submission States

```
[Unanswered] → [Validating] → [Marked] → [Scored]
      ↓             ↓           ↓          ↓
   400 Error    422 Error   Database   Cache Update
```

---

## 📊 Analytics & Metrics

The API tracks:
- **Response times** per question type
- **Answer accuracy** by question difficulty
- **Time spent** per question for ML training
- **Error rates** by endpoint and error type
- **Concurrent users** and system load

---

## 🔮 Future Enhancements

- **Real-time notifications** for exam updates
- **Advanced analytics** dashboard
- **AI-powered feedback** for essay questions
- **Plagiarism detection** for submitted answers
- **Voice-to-text** support for accessibility
- **Offline exam mode** with sync capabilities

---

## 📞 Support

For technical support or API questions:
- 📧 Email: api-support@your-domain.com
- 📚 Documentation: https://docs.your-domain.com
- 🐛 Bug Reports: https://github.com/your-org/ess-laravel
- 💬 Community: https://discord.gg/your-community

---

*Last Updated: June 2025*
*API Version: 1.0*
*Laravel Version: 12.x*
