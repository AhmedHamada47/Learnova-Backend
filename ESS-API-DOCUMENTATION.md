# ESS API Documentation

## Overview

This document provides documentation for the ESS API endpoints available in your Laravel 12 application. These endpoints are designed to work with the multi-tenant architecture of your application.

## Base URL

All API endpoints are relative to your tenant domain:

```
https://your-tenant-domain.com
```

## Authentication

Most public endpoints don't require authentication. Protected endpoints require a valid JWT token which can be obtained through the login endpoint.

**Login Endpoint:**
```
POST /api/login

Body:
{
  "email": "user@example.com",
  "password": "password"
}
```

**Using the Token:**

Include the token in the Authorization header for protected requests:
```
Authorization: Bearer {your_token}
```

## Courses API

### Get All Courses

Retrieves a paginated list of courses with support for filtering, sorting, and pagination.

```
GET /api/courses
```

**Query Parameters:**
- `page`: Page number (default: 1)
- `per_page`: Items per page (default: 6)
- `filter[educational_level_id]`: Filter by education level ID
- `filter[educational_department_id]`: Filter by department ID
- `filter[name]`: Filter by name (partial match)
- `filter[code]`: Filter by code (partial match)
- `sort`: Field to sort by (prefix with `-` for descending order)

**Example Response:**
```json
{
  "success": true,
  "data": {
    "courses": [
      {
        "id": 1,
        "name": "Mathematics",
        "code": "MATH101",
        "color": "#4287f5",
        "image": "https://your-domain.com/storage/images/math.webp",
        "department": {
          "id": 1,
          "name": "Science"
        },
        "level": {
          "id": 2,
          "name": "Secondary"
        },
        "materials_count": 15,
        "has_online_exams": true,
        "has_offline_exams": false
      },
      // More courses...
    ],
    "pagination": {
      "total": 25,
      "per_page": 6,
      "current_page": 1,
      "last_page": 5,
      "from": 1,
      "to": 6,
      "total_pages": 5
    }
  }
}
```

### Search Courses

Searches for courses based on a search term.

```
GET /api/courses/search
```

**Query Parameters:**
- `query`: Search term (required)
- `page`: Page number (default: 1)
- `per_page`: Items per page (default: 6)
- `filter[educational_level_id]`: Filter by education level ID
- `filter[educational_department_id]`: Filter by department ID

**Example Response:** Similar to Get All Courses response

### Get Featured Courses

Retrieves the latest 6 courses as featured courses.

```
GET /api/courses/featured
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "featured_courses": [
      {
        "id": 1,
        "name": "Mathematics",
        "code": "MATH101",
        "color": "#4287f5",
        "image": "https://your-domain.com/storage/images/math.webp",
        "department": {
          "id": 1,
          "name": "Science"
        },
        "level": {
          "id": 2,
          "name": "Secondary"
        }
      },
      // More courses...
    ]
  }
}
```

### Get Courses by Department

Retrieves courses filtered by department ID.

```
GET /api/courses/department/{departmentId}
```

**Path Parameters:**
- `departmentId`: ID of the department

**Query Parameters:**
- `page`: Page number (default: 1)
- `per_page`: Items per page (default: 6)
- `filter[educational_level_id]`: Filter by education level ID
- `filter[name]`: Filter by name (partial match)

**Example Response:** Similar to Get All Courses response

### Get Courses by Education Level

Retrieves courses filtered by education level ID.

```
GET /api/courses/level/{levelId}
```

**Path Parameters:**
- `levelId`: ID of the education level

**Query Parameters:**
- `page`: Page number (default: 1)
- `per_page`: Items per page (default: 6)
- `filter[educational_department_id]`: Filter by department ID
- `filter[name]`: Filter by name (partial match)

**Example Response:** Similar to Get All Courses response

### Get Education Levels

Retrieves all education levels for filtering.

```
GET /api/courses/education-levels
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "education_levels": [
      {
        "id": 1,
        "name": "Primary"
      },
      {
        "id": 2,
        "name": "Secondary"
      },
      // More levels...
    ]
  }
}
```

### Get Course Details

Retrieves detailed information about a specific course.

```
GET /api/courses/{id}
```

**Path Parameters:**
- `id`: ID of the course

**Example Response:**
```json
{
  "success": true,
  "data": {
    "course": {
      "id": 1,
      "name": "Mathematics",
      "code": "MATH101",
      "color": "#4287f5",
      "image": "https://your-domain.com/storage/images/math.webp",
      "department": {
        "id": 1,
        "name": "Science"
      },
      "level": {
        "id": 2,
        "name": "Secondary"
      },
      "materials": [
        {
          "id": 1,
          "name": "Introduction to Algebra",
          "description": "Basic algebraic concepts",
          "created_at": "2025-05-01T10:00:00Z"
        },
        // More materials...
      ],
      "ideas": [
        {
          "id": 1,
          "title": "Interactive Geometry Tool",
          "description": "A tool for visualizing geometric concepts",
          "created_at": "2025-05-02T14:30:00Z"
        },
        // More ideas...
      ],
      "instructors": [
        {
          "id": 5,
          "name": "John Doe",
          "email": "john.doe@example.com",
          "avatar": "https://your-domain.com/storage/avatars/john.webp",
          "type": "teacher",
          "semester_id": 2
        },
        // More instructors...
      ]
    }
  }
}
```

## Instructors API

### Get All Instructors

Retrieves a paginated list of instructors.

```
GET /api/instructors
```

**Query Parameters:**
- `page`: Page number (default: 1)
- `per_page`: Items per page (default: 10)
- `filter[name]`: Filter by name (partial match)
- `filter[email]`: Filter by email (partial match)
- `sort`: Field to sort by (prefix with `-` for descending order)

**Example Response:**
```json
{
  "success": true,
  "data": {
    "instructors": [
      {
        "id": 5,
        "name": "John Doe",
        "email": "john.doe@example.com",
        "avatar": "https://your-domain.com/storage/avatars/john.webp",
        "type": "teacher",
        "course_count": 3,
        "created_at": "2025-01-15T08:30:00Z"
      },
      // More instructors...
    ],
    "pagination": {
      "total": 15,
      "per_page": 10,
      "current_page": 1,
      "last_page": 2,
      "from": 1,
      "to": 10
    }
  }
}
```

### Get Instructor Details

Retrieves detailed information about a specific instructor, including their courses.

```
GET /api/instructors/{id}
```

**Path Parameters:**
- `id`: ID of the instructor

**Query Parameters:**
- `semester_id`: Filter courses by semester ID (optional, defaults to active semester)

**Example Response:**
```json
{
  "success": true,
  "data": {
    "instructor": {
      "id": 5,
      "name": "John Doe",
      "email": "john.doe@example.com",
      "avatar": "https://your-domain.com/storage/avatars/john.webp",
      "type": "teacher",
      "created_at": "2025-01-15T08:30:00Z",
      "courses": [
        {
          "id": 1,
          "name": "Mathematics",
          "code": "MATH101",
          "color": "#4287f5",
          "image": "https://your-domain.com/storage/images/math.webp",
          "department": {
            "id": 1,
            "name": "Science"
          },
          "level": {
            "id": 2,
            "name": "Secondary"
          },
          "semester": {
            "id": 3,
            "name": "Spring 2025",
            "active": true
          },
          "assigned_at": "2025-01-20T10:15:00Z"
        },
        // More courses...
      ],
      "courses_count": 3,
      "current_semester": {
        "id": 3,
        "name": "Spring 2025",
        "active": true
      }
    }
  }
}
```

### Get Course Instructors

Retrieves instructors assigned to a specific course.

```
GET /api/instructors/course/{courseId}
```

**Path Parameters:**
- `courseId`: ID of the course

**Query Parameters:**
- `semester_id`: Filter by semester ID (optional, defaults to active semester)

**Example Response:**
```json
{
  "success": true,
  "data": {
    "course": {
      "id": 1,
      "name": "Mathematics",
      "code": "MATH101",
      "color": "#4287f5",
      "image": "https://your-domain.com/storage/images/math.webp"
    },
    "instructors": [
      {
        "id": 5,
        "name": "John Doe",
        "email": "john.doe@example.com",
        "avatar": "https://your-domain.com/storage/avatars/john.webp",
        "type": "teacher",
        "semester": {
          "id": 3,
          "name": "Spring 2025",
          "active": true
        },
        "assigned_at": "2025-01-20T10:15:00Z"
      },
      // More instructors...
    ],
    "current_semester": {
      "id": 3,
      "name": "Spring 2025",
      "active": true
    }
  }
}
```

### Get Semesters

Retrieves all semesters for filtering, highlighting the active semester.

```
GET /api/instructors/semesters
```

**Example Response:**
```json
{
  "success": true,
  "data": {
    "semesters": [
      {
        "id": 3,
        "name": "Spring 2025",
        "active": true
      },
      {
        "id": 2,
        "name": "Fall 2024",
        "active": false
      },
      // More semesters...
    ],
    "active_semester": {
      "id": 3,
      "name": "Spring 2025",
      "active": true
    }
  }
}
```

## Testing the API

You can test these API endpoints using the built-in API Tester tool at `/api-tester`. This tool allows you to:

1. Browse all available endpoints
2. Send requests with parameters and headers
3. View formatted responses
4. Test authentication flows

The tool is only available in non-production environments and requires no additional configuration.
