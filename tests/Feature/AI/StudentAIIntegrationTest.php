<?php

namespace Tests\Feature\AI;

use Tests\TestCase;
use App\Models\Tenant\Users\User;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;

class StudentAIIntegrationTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $tenant;
    protected $student;
    protected $course;
    protected $courseIdea;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test tenant and switch to it
        $this->tenant = \App\Models\Tenant::create([
            'data' => ['academy_code' => 'test_academy']
        ]);
        $this->tenant->domains()->create(['domain' => 'test.localhost']);
        
        // Initialize tenancy
        tenancy()->initialize($this->tenant);
        
        // Run tenant migrations
        $this->artisan('migrate', ['--database' => 'tenant']);
        
        // Create test student
        $this->student = User::factory()->create([
            'type' => 'student',
            'email' => 'student@test.com',
            'name' => 'Test Student'
        ]);
        
        // Create test course and course idea
        $this->course = Course::create([
            'name' => 'Test Mathematics Course',
            'code' => 'MATH101',
            'educational_level_id' => 1,
            'educational_department_id' => 1
        ]);
        
        $this->courseIdea = CourseIdea::create([
            'name' => 'Calculus Fundamentals',
            'course_id' => $this->course->id,
            'order' => 1,
            'user_id' => $this->student->id
        ]);
    }

    /**
     * Test AI service environment configuration
     */
    public function test_ai_service_configuration()
    {
        $aiServiceUrl = env('AI_STUDENT_INSIGHTS');
        $this->assertNotNull($aiServiceUrl, 'AI_STUDENT_INSIGHTS environment variable should be set');
        $this->assertStringContainsString('http', $aiServiceUrl, 'AI service URL should be a valid HTTP URL');
        
        $timeout = env('AI_API_TIMEOUT', 10);
        $this->assertIsNumeric($timeout, 'AI_API_TIMEOUT should be numeric');
        $this->assertGreaterThan(0, $timeout, 'AI_API_TIMEOUT should be positive');
    }

    /**
     * Test student weakness analysis endpoint
     */
    public function test_student_weakness_analysis_endpoint()
    {
        Sanctum::actingAs($this->student);
        
        $response = $this->getJson('/api/student/ai/weakness/portal', [
            'Accept-Language' => 'ar'
        ]);
        
        // Should return success response structure
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'student_id',
                        'weaknesses',
                        'recommendations', 
                        'overall_score',
                        'last_analysis',
                        'improvement_areas'
                    ],
                    'meta' => [
                        'generated_at',
                        'language',
                        'portal_optimized'
                    ]
                ]);
        
        // Verify student ID matches authenticated user
        $response->assertJson([
            'success' => true,
            'data' => [
                'student_id' => $this->student->id
            ],
            'meta' => [
                'language' => 'ar',
                'portal_optimized' => true
            ]
        ]);
    }

    /**
     * Test quiz recommendations history endpoint
     */
    public function test_quiz_recommendations_history_endpoint()
    {
        Sanctum::actingAs($this->student);
        
        $response = $this->getJson("/api/student/ai/quiz/recommendations/{$this->student->id}", [
            'Accept-Language' => 'en'
        ]);
        
        // Should return success response structure
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'recommendations',
                        'total_count'
                    ],
                    'meta' => [
                        'filters_applied',
                        'generated_at',
                        'language',
                        'portal_optimized'
                    ]
                ]);
        
        // Verify response metadata
        $response->assertJson([
            'success' => true,
            'meta' => [
                'language' => 'en',
                'portal_optimized' => true
            ]
        ]);
    }

    /**
     * Test quiz recommendations with filters
     */
    public function test_quiz_recommendations_with_filters()
    {
        Sanctum::actingAs($this->student);
        
        $response = $this->getJson("/api/student/ai/quiz/recommendations/{$this->student->id}?" . http_build_query([
            'course_id' => $this->course->id,
            'limit' => 10,
            'purpose' => 'practice'
        ]));
        
        $response->assertStatus(200);
        
        // Verify filters are recorded in metadata
        $responseData = $response->json();
        $this->assertArrayHasKey('filters_applied', $responseData['meta']);
    }

    /**
     * Test quiz recommendation explanation endpoint
     */
    public function test_quiz_recommendation_explanation_endpoint()
    {
        Sanctum::actingAs($this->student);
        
        $testRecommendationId = 'qr-test-12345';
        
        $response = $this->getJson("/api/student/ai/quiz/explain/{$testRecommendationId}", [
            'Accept-Language' => 'ar'
        ]);
        
        // Should return response structure (may be 404 for non-existent recommendation)
        $this->assertContains($response->status(), [200, 404]);
        
        if ($response->status() === 200) {
            $response->assertJsonStructure([
                'success',
                'data' => [
                    'recommendation_id',
                    'explanation',
                    'reasoning_details',
                    'learning_objectives',
                    'expected_outcomes'
                ],
                'meta' => [
                    'generated_at',
                    'language',
                    'portal_optimized'
                ]
            ]);
        }
    }

    /**
     * Test authentication requirement
     */
    public function test_endpoints_require_authentication()
    {
        // Test weakness endpoint without auth
        $response = $this->getJson('/api/student/ai/weakness/portal');
        $response->assertStatus(401);
        
        // Test quiz history endpoint without auth  
        $response = $this->getJson("/api/student/ai/quiz/recommendations/{$this->student->id}");
        $response->assertStatus(401);
        
        // Test explanation endpoint without auth
        $response = $this->getJson('/api/student/ai/quiz/explain/test-id');
        $response->assertStatus(401);
    }

    /**
     * Test rate limiting
     */
    public function test_rate_limiting_applied()
    {
        Sanctum::actingAs($this->student);
        
        // Make multiple requests to test rate limiting
        $requestCount = 5;
        for ($i = 0; $i < $requestCount; $i++) {
            $response = $this->getJson('/api/student/ai/weakness/portal');
            // Should be successful for reasonable number of requests
            $this->assertContains($response->status(), [200, 429]);
        }
    }

    /**
     * Test non-student access restriction
     */
    public function test_non_student_access_restriction()
    {
        // Create a non-student user
        $instructor = User::factory()->create([
            'type' => 'instructor',
            'email' => 'instructor@test.com'
        ]);
        
        Sanctum::actingAs($instructor);
        
        // Should be forbidden for non-students
        $response = $this->getJson('/api/student/ai/weakness/portal');
        $response->assertStatus(403)
                ->assertJson([
                    'success' => false,
                    'error_code' => 'UNAUTHORIZED_ACCESS'
                ]);
    }

    /**
     * Test AI service integration points
     */
    public function test_ai_service_methods_exist()
    {
        $weaknessService = app(\App\Services\AI\AIWeaknessService::class);
        $quizService = app(\App\Services\AI\AIQuizService::class);
        
        // Test that entity resolution methods exist
        $this->assertTrue(
            method_exists($weaknessService, 'getStudentWeaknessesWithNames'),
            'AIWeaknessService should have getStudentWeaknessesWithNames method'
        );
        
        $this->assertTrue(
            method_exists($quizService, 'getRecommendationHistoryWithNames'),
            'AIQuizService should have getRecommendationHistoryWithNames method'
        );
        
        $this->assertTrue(
            method_exists($quizService, 'getRecommendationExplanationWithNames'),
            'AIQuizService should have getRecommendationExplanationWithNames method'
        );
    }

    /**
     * Test entity resolution functionality
     */
    public function test_entity_resolution_functionality()
    {
        // Test Course and CourseIdea models exist and work
        $this->assertInstanceOf(Course::class, $this->course);
        $this->assertInstanceOf(CourseIdea::class, $this->courseIdea);
        
        // Test bulk resolution methods work
        $courseIds = [$this->course->id];
        $courseNames = Course::whereIn('id', $courseIds)->pluck('name', 'id')->toArray();
        $this->assertArrayHasKey($this->course->id, $courseNames);
        $this->assertEquals('Test Mathematics Course', $courseNames[$this->course->id]);
        
        $courseIdeaIds = [$this->courseIdea->id];
        $courseIdeaNames = CourseIdea::whereIn('id', $courseIdeaIds)->pluck('name', 'id')->toArray();
        $this->assertArrayHasKey($this->courseIdea->id, $courseIdeaNames);
        $this->assertEquals('Calculus Fundamentals', $courseIdeaNames[$this->courseIdea->id]);
    }

    /**
     * Test health check endpoint
     */
    public function test_health_check_endpoint()
    {
        $response = $this->getJson('/api/ai/health');
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'status',
                    'service',
                    'tenant_id',
                    'timestamp',
                    'version',
                    'endpoints'
                ])
                ->assertJson([
                    'status' => 'healthy',
                    'service' => 'AI Student Insights'
                ]);
    }

    /**
     * Test documentation endpoint
     */
    public function test_documentation_endpoint()
    {
        $response = $this->getJson('/api/public/ai/docs');
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'title',
                    'version',
                    'description',
                    'documentation_url',
                    'endpoints',
                    'authentication',
                    'supported_languages',
                    'features'
                ]);
    }

    /**
     * Test samples endpoint for frontend developers
     */
    public function test_samples_endpoint()
    {
        $response = $this->getJson('/api/public/ai/samples');
        
        $response->assertStatus(200)
                ->assertJsonStructure([
                    'weakness_analysis_sample',
                    'quiz_recommendations_sample', 
                    'quiz_explanation_sample'
                ]);
    }

    /**
     * Test validation errors
     */
    public function test_validation_errors()
    {
        Sanctum::actingAs($this->student);
        
        // Test invalid parameters for quiz history
        $response = $this->getJson("/api/student/ai/quiz/recommendations/{$this->student->id}?" . http_build_query([
            'limit' => 100, // Exceeds max of 50
            'purpose' => 'invalid_purpose'
        ]));
        
        $response->assertStatus(422)
                ->assertJson([
                    'success' => false,
                    'error_code' => 'VALIDATION_ERROR'
                ]);
    }
}