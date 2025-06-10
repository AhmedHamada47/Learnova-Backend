<?php

use App\Http\Controllers\Api\Tenant\AI\StudentWeaknessController;
use App\Http\Controllers\Api\Tenant\AI\StudentQuizController;
use App\Http\Controllers\Api\Tenant\AI\QuizGenerationController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| AI API Routes for React Student Portal
|--------------------------------------------------------------------------
|
| These routes handle AI-powered features for students including weakness
| analysis, quiz recommendations, and explanation functionality. All routes
| require authentication and enforce tenant isolation.
|
| Cleaned up to provide only the three required APIs:
| 1. Student weakness analysis
| 2. Quiz recommendations history
| 3. Quiz recommendation explanation
|
*/

// Student AI endpoints - Rate limited and authenticated
Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    'auth:sanctum',
    'throttle:student-ai-api', // Custom rate limiter for AI endpoints
])->prefix('api/student/ai')->name('api.student.ai.')->group(function () {

    // Student Weakness Analysis Endpoint
    Route::prefix('weakness')->name('weakness.')->group(function () {
        // Get student's personal weakness analysis for portal
        Route::get('/portal', [StudentWeaknessController::class, 'getWeaknesses'])
            ->name('portal');
    });

    // Quiz Recommendation Endpoints
    Route::prefix('quiz')->name('quiz.')->group(function () {
        // Get quiz recommendations history for portal
        Route::get('/recommendations/history', [StudentQuizController::class, 'getHistory'])
            ->name('recommendations');

        // Get explanation for a specific recommendation for portal
        Route::get('/explain/{recommendationId}', [StudentQuizController::class, 'getExplanation'])
            ->name('explanation')
            ->where('recommendationId', '[a-zA-Z0-9\-]+');
            
        // Generate personalized quiz recommendation
        Route::post('/generate', [QuizGenerationController::class, 'generatePersonalizedQuiz'])
            ->name('generate')
            ->middleware('throttle:quiz-generation'); // Special rate limit for quiz generation
    });
});

// Health check endpoint (no authentication required)
Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    'throttle:health-check', // Light rate limiting for health checks
])->prefix('api/ai')->name('api.ai.')->group(function () {

    // AI service health check
    Route::get('/health', function () {
        return response()->json([
            'status' => 'healthy',
            'service' => 'AI Student Insights',
            'tenant_id' => tenant()->id,
            'timestamp' => now()->toISOString(),
            'version' => '1.0.0',
            'endpoints' => [
                'weakness_portal' => '/api/student/ai/weakness/portal',
                'quiz_recommendations' => '/api/student/ai/quiz/recommendations/{studentId}',
                'quiz_explanation' => '/api/student/ai/quiz/explain/{recommendationId}',
            ]
        ]);
    })->name('health');
});

// Public documentation endpoint
Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    'throttle:public-ai', // Very restrictive rate limiting for public endpoints
])->prefix('api/public/ai')->name('api.public.ai.')->group(function () {

    // API documentation endpoint
    Route::get('/docs', function () {
        return response()->json([
            'title' => 'AI Student Insights API for React Portal',
            'version' => '1.0.0',
            'description' => 'Clean AI-powered educational analytics APIs for student portal',
            'documentation_url' => url('/request-docs'),
            'endpoints' => [
                'weakness_analysis' => [
                    'url' => '/api/student/ai/weakness/portal',
                    'method' => 'GET',
                    'description' => 'Get student weakness analysis with entity names resolved',
                    'auth_required' => true,
                    'rate_limit' => '60 per minute, 30 per hour per student'
                ],
                'quiz_recommendations' => [
                    'url' => '/api/student/ai/quiz/recommendations/{studentId}',
                    'method' => 'GET',
                    'description' => 'Get quiz recommendation history with course and focus area names',
                    'auth_required' => true,
                    'rate_limit' => '60 per minute'
                ],
                'quiz_explanation' => [
                    'url' => '/api/student/ai/quiz/explain/{recommendationId}',
                    'method' => 'GET',
                    'description' => 'Get detailed explanation for quiz recommendation',
                    'auth_required' => true,
                    'rate_limit' => '60 per minute'
                ]
            ],
            'authentication' => 'Bearer token required (Laravel Sanctum)',
            'supported_languages' => ['en', 'ar'],
            'features' => [
                'entity_id_resolution' => 'Course and CourseIdea IDs resolved to names',
                'multi_language_support' => 'Arabic and English via Accept-Language header',
                'real_ai_integration' => 'No mock data - connects to actual AI Student Insights service',
                'tenant_isolation' => 'Multi-tenant architecture with proper data isolation'
            ]
        ]);
    })->name('docs');
});
