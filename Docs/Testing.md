# Student Course Service Testing Documentation

## Overview

This document provides comprehensive testing guidelines for the Student Course Service and API endpoints. The testing strategy covers three main areas:

1. **Unit Testing** - Testing individual service methods in isolation
2. **Integration Testing** - Testing API endpoints with database interactions
3. **Additional Testing** - Edge cases, performance, and security testing

## 5.1 Unit Testing

### Purpose
Unit tests focus on testing individual methods of the `StudentCourseService` class in isolation, ensuring that each method behaves correctly under various conditions.

### Test Coverage

#### Core Service Methods
- `getAllCourses()` - Pagination and filtering functionality
- `transformCoursesData()` - Data transformation logic
- `registerStudentForCourses()` - Complete registration workflow
- `getStudentRegisteredCourses()` - Registered courses retrieval
- `getAvailableCoursesForStudent()` - Available courses with filtering
- `getPassedCourseIds()` - Student progress tracking
- `hasMetPrerequisites()` - Prerequisite validation
- `getCoursePrerequisites()` - Prerequisite retrieval

#### Validation Methods
- `getValidSemester()` - Semester validation
- `validateCoursesForStudentLevel()` - Level matching validation
- `validateCourseAvailability()` - Course availability checks
- `checkExistingEnrollments()` - Duplicate enrollment prevention
- `checkPassedCourses()` - Already passed course checks
- `validatePrerequisites()` - Prerequisites validation

### Running Unit Tests

```bash
# Run all unit tests
php artisan test tests/Unit/Services/StudentCourseServiceTest.php

# Run specific test method
php artisan test tests/Unit/Services/StudentCourseServiceTest.php --filter=it_can_get_all_courses_with_pagination

# Run with coverage
php artisan test tests/Unit/Services/StudentCourseServiceTest.php --coverage
```

### Key Test Scenarios

#### 1. Data Retrieval Tests
- **Pagination**: Verify correct page size and navigation
- **Filtering**: Test search functionality and filters
- **Relationships**: Ensure proper loading of related models
- **Empty Results**: Handle cases with no data

#### 2. Registration Logic Tests
- **Successful Registration**: Valid course registration flow
- **Validation Failures**: Invalid student level, missing semester
- **Business Rules**: Prerequisites, availability, duplicates
- **Transaction Rollback**: Database consistency on failures

#### 3. Permission and Access Tests
- **Student Level Matching**: Courses must match student's education level
- **Semester Restrictions**: Only active semesters allow registration
- **Course Availability**: Courses must have assigned teachers
- **Prerequisites**: Student must meet course prerequisites

## 5.2 Integration Testing

### Purpose
Integration tests verify that the API endpoints work correctly with the database and return proper HTTP responses under various scenarios.

### Test Coverage

#### API Endpoints
- `GET /api/student/courses` - List all courses
- `POST /api/student/courses/register` - Register for courses
- `GET /api/student/courses/registered` - Get registered courses
- `GET /api/student/courses/available` - Get available courses

#### Authentication & Authorization
- **Unauthenticated Requests**: Proper 401 responses
- **Student-Only Access**: Verify only students can access endpoints
- **Token Validation**: Sanctum token authentication

#### Request Validation
- **Required Fields**: Missing or invalid course IDs
- **Data Types**: Proper validation of array and integer fields
- **Business Logic**: Course existence, semester validity

### Running Integration Tests

```bash
# Run all feature tests
php artisan test tests/Feature/Api/StudentCoursesControllerTest.php

# Run specific endpoint tests
php artisan test tests/Feature/Api/StudentCoursesControllerTest.php --filter=it_can_get_all_courses

# Run with database refresh
php artisan test tests/Feature/Api/StudentCoursesControllerTest.php --env=testing
```

### Key Test Scenarios

#### 1. Happy Path Tests
- **Successful Course Listing**: Proper JSON structure and data
- **Successful Registration**: Valid course registration with proper response
- **Successful Data Retrieval**: Registered and available courses

#### 2. Error Handling Tests
- **Validation Errors**: 422 responses with proper error messages
- **Authentication Errors**: 401 responses for unauthenticated requests
- **Business Logic Errors**: 422 responses for business rule violations

#### 3. Edge Cases
- **Empty Results**: Proper handling when no data exists
- **Large Datasets**: Performance with many courses
- **Concurrent Access**: Multiple students registering simultaneously

## 5.3 Additional Testing

### Performance Testing

#### Load Testing
```bash
# Using Apache Bench for basic load testing
ab -n 1000 -c 10 http://localhost/api/student/courses

# Using Artillery for more advanced testing
artillery run load-test-config.yml
```

#### Performance Benchmarks
- **Course Listing**: < 200ms for 100 courses
- **Registration**: < 500ms for multiple course registration
- **Database Queries**: Optimize N+1 queries with eager loading

### Security Testing

#### Authentication Testing
- **Token Expiration**: Verify expired tokens are rejected
- **Invalid Tokens**: Test with malformed or fake tokens
- **Cross-Tenant Access**: Ensure tenant isolation

#### Input Validation
- **SQL Injection**: Test with malicious SQL in search parameters
- **XSS Prevention**: Verify proper input sanitization
- **Mass Assignment**: Test for unintended field updates

#### Authorization Testing
- **Role-Based Access**: Only students can register for courses
- **Data Isolation**: Students can only see their own registrations
- **Course Level Access**: Students can only register for their level

### Data Integrity Testing

#### Transaction Testing
- **Rollback Scenarios**: Verify database consistency on failures
- **Concurrent Modifications**: Test race conditions
- **Referential Integrity**: Ensure foreign key constraints

#### Business Rule Testing
- **Prerequisite Enforcement**: Verify prerequisite validation
- **Enrollment Limits**: Test course capacity restrictions
- **Semester Boundaries**: Validate semester-based restrictions

### Error Recovery Testing

#### Database Failures
- **Connection Loss**: Handle database connection failures gracefully
- **Deadlock Recovery**: Retry logic for database deadlocks
- **Constraint Violations**: Proper error messages for constraint failures

#### External Service Failures
- **Cache Failures**: Graceful degradation when Redis is unavailable
- **File System Issues**: Handle file storage failures

## Test Data Management

### Factory Usage
```php
// Create test data using factories
$student = User::factory()->create(['type' => 'student']);
$course = Course::factory()->create();
$semester = EducationSemester::factory()->create(['active' => true]);
```

### Database Seeding for Tests
```php
// Use seeders for complex test scenarios
$this->seed(TenantDatabaseSeeder::class);
```

### Test Environment Configuration
```bash
# Copy test environment file
cp .env.testing.example .env.testing

# Configure test database
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
```

## Continuous Integration

### GitHub Actions/GitLab CI
```yaml
# Example CI configuration
test:
  script:
    - composer install
    - php artisan key:generate
    - php artisan migrate --seed
    - php artisan test
```

### Quality Gates
- **Code Coverage**: Minimum 80% coverage
- **Test Success Rate**: 100% test pass rate
- **Performance Benchmarks**: Response times within limits

## Debugging Test Failures

### Common Issues
1. **Database State**: Ensure proper database refresh between tests
2. **Factory Dependencies**: Verify all required relationships are created
3. **Authentication**: Ensure proper user authentication in feature tests
4. **Validation Rules**: Check that validation rules match test expectations

### Debug Commands
```bash
# Run tests with verbose output
php artisan test --verbose

# Run specific failing test
php artisan test --filter=test_method_name

# Debug with dd() or dump() in tests
```

## Best Practices

### Test Organization
- **Arrange-Act-Assert**: Clear test structure
- **Single Responsibility**: One assertion per test when possible
- **Descriptive Names**: Test method names should describe the scenario
- **Test Independence**: Tests should not depend on each other

### Mock Usage
- **External Services**: Mock external API calls
- **Complex Dependencies**: Mock complex service dependencies
- **Time-Sensitive Logic**: Mock Carbon/DateTime for consistent results

### Assertions
```php
// Prefer specific assertions
$this->assertCount(5, $results);
$this->assertInstanceOf(LengthAwarePaginator::class, $paginator);
$this->assertDatabaseHas('table', ['field' => 'value']);
```

## Maintenance

### Regular Test Review
- **Monthly Review**: Check test coverage and performance
- **Quarterly Cleanup**: Remove obsolete tests and update patterns
- **Annual Assessment**: Review testing strategy and tools

### Test Documentation Updates
- **Feature Changes**: Update tests when features change
- **API Modifications**: Ensure tests reflect current API contracts
- **Business Rules**: Update tests when business logic changes
