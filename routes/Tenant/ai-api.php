<?php

use App\Http\Controllers\Api\Tenant\AI\StudentWeaknessController;
use App\Http\Controllers\Api\Tenant\AI\StudentQuizController;
use App\Http\Controllers\Api\Tenant\AI\StudentProgressController;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| AI API Routes
|--------------------------------------------------------------------------
|
| These routes handle AI-powered features for students including weakness
| analysis, quiz recommendations, and progress tracking. All routes require
| authentication and enforce tenant isolation.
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
    
    // Student Weakness Analysis Endpoints
    Route::prefix('weakness')->name('weakness.')->group(function () {
        // Get student's personal weakness analysis
        Route::get('/', [StudentWeaknessController::class, 'getWeaknesses'])
            ->name('index');
        
        // Get course-specific weakness analysis
        Route::get('/course/{courseId}', [StudentWeaknessController::class, 'getCourseWeaknessAnalysis'])
            ->name('course')
            ->where('courseId', '[0-9]+');
        
        // Get improvement suggestions
        Route::post('/suggestions', [StudentWeaknessController::class, 'getImprovementSuggestions'])
            ->name('suggestions');
        
        // Get progress tracking for weaknesses
        Route::get('/progress', [StudentWeaknessController::class, 'getProgressTracking'])
            ->name('progress');
    });

    // Quiz Recommendation Endpoints
    Route::prefix('quiz')->name('quiz.')->group(function () {
        // Get personalized quiz recommendations
        Route::post('/recommendations', [StudentQuizController::class, 'getRecommendations'])
            ->name('recommendations');
        
        // Submit quiz answers and get feedback
        Route::post('/submit', [StudentQuizController::class, 'submitAnswers'])
            ->name('submit');
        
        // Get quiz history
        Route::get('/history', [StudentQuizController::class, 'getHistory'])
            ->name('history');
        
        // Get explanation for a specific recommendation
        Route::get('/explanation/{recommendationId}', [StudentQuizController::class, 'getExplanation'])
            ->name('explanation')
            ->where('recommendationId', '[a-zA-Z0-9\-]+');
        
        // Quick practice endpoint (simplified, immediate quiz)
        Route::post('/quick-practice', [StudentQuizController::class, 'getQuickPractice'])
            ->name('quick_practice')
            ->middleware('throttle:quick-practice'); // More restrictive rate limiting
    });

    // Student Progress and Analytics Endpoints
    Route::prefix('progress')->name('progress.')->group(function () {
        // Get comprehensive progress overview
        Route::get('/', [StudentProgressController::class, 'getProgress'])
            ->name('index');
        
        // Get AI-generated insights about learning patterns
        Route::get('/insights', [StudentProgressController::class, 'getInsights'])
            ->name('insights');
        
        // Get personalized study dashboard
        Route::get('/dashboard', [StudentProgressController::class, 'getDashboard'])
            ->name('dashboard');
        
        // Get learning goals and milestones
        Route::get('/goals', [StudentProgressController::class, 'getGoals'])
            ->name('goals');
    });
});

// Admin AI endpoints (for instructors and moderators)
Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    'auth:sanctum',
    'throttle:admin-ai-api', // Higher rate limits for admin users
    'can:access-ai-admin', // Custom authorization policy
])->prefix('api/admin/ai')->name('api.admin.ai.')->group(function () {
    
    // Weakness Pattern Management (Admin)
    Route::prefix('weakness')->name('weakness.')->group(function () {
        // Get all weakness patterns for tenant
        Route::get('/patterns', function () {
            // This would be implemented in a separate AdminWeaknessController
            return response()->json(['message' => 'Admin weakness patterns endpoint']);
        })->name('patterns');
        
        // Trigger new weakness analysis
        Route::post('/analyze', function () {
            return response()->json(['message' => 'Trigger weakness analysis endpoint']);
        })->name('analyze');
        
        // Get weakness statistics
        Route::get('/statistics', function () {
            return response()->json(['message' => 'Weakness statistics endpoint']);
        })->name('statistics');
    });
    
    // Quiz Management (Admin)
    Route::prefix('quiz')->name('quiz.')->group(function () {
        // Get all quiz recommendations for tenant
        Route::get('/recommendations', function () {
            return response()->json(['message' => 'Admin quiz recommendations endpoint']);
        })->name('recommendations');
        
        // Generate bulk recommendations
        Route::post('/bulk-generate', function () {
            return response()->json(['message' => 'Bulk generate recommendations endpoint']);
        })->name('bulk_generate');
        
        // Get quiz analytics
        Route::get('/analytics', function () {
            return response()->json(['message' => 'Quiz analytics endpoint']);
        })->name('analytics');
    });
    
    // Training Management (Admin)
    Route::prefix('training')->name('training.')->group(function () {
        // Trigger model training
        Route::post('/trigger', function () {
            return response()->json(['message' => 'Trigger training endpoint']);
        })->name('trigger');
        
        // Get training status
        Route::get('/status', function () {
            return response()->json(['message' => 'Training status endpoint']);
        })->name('status');
        
        // Get training history
        Route::get('/history', function () {
            return response()->json(['message' => 'Training history endpoint']);
        })->name('history');
    });
});

// Health check endpoints (no authentication required)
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
        ]);
    })->name('health');
    
    // AI service capabilities
    Route::get('/capabilities', function () {
        return response()->json([
            'services' => [
                'weakness_analysis' => true,
                'quiz_recommendations' => true,
                'progress_tracking' => true,
                'training_management' => true,
            ],
            'features' => [
                'personalized_recommendations' => true,
                'real_time_feedback' => true,
                'multi_language_support' => true,
                'adaptive_difficulty' => true,
            ],
            'supported_languages' => ['en', 'ar'],
            'max_questions_per_quiz' => 20,
            'max_daily_quizzes' => 10,
        ]);
    })->name('capabilities');
});

// Public AI endpoints (for integration testing and documentation)
Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    'throttle:public-ai', // Very restrictive rate limiting for public endpoints
])->prefix('api/public/ai')->name('api.public.ai.')->group(function () {
    
    // API documentation endpoint
    Route::get('/docs', function () {
        return response()->json([
            'title' => 'AI Student Insights API',
            'version' => '1.0.0',
            'description' => 'AI-powered educational analytics and recommendations',
            'documentation_url' => url('/docs/ai-integration'),
            'endpoints' => [
                'student' => [
                    'weakness_analysis' => '/api/student/ai/weakness',
                    'quiz_recommendations' => '/api/student/ai/quiz',
                    'progress_tracking' => '/api/student/ai/progress',
                ],
                'admin' => [
                    'pattern_management' => '/api/admin/ai/weakness',
                    'quiz_management' => '/api/admin/ai/quiz',
                    'training_management' => '/api/admin/ai/training',
                ],
            ],
            'authentication' => 'Bearer token required (Laravel Sanctum)',
            'rate_limits' => [
                'student' => '60 requests per minute',
                'admin' => '120 requests per minute',
                'quick_practice' => '20 requests per hour',
            ],
        ]);
    })->name('docs');
    
    // Sample responses for frontend developers
    Route::get('/samples', function () {
        return response()->json([
            'weakness_analysis' => [
                'student_id' => 123,
                'weaknesses' => [
                    [
                        'area' => 'Algebra',
                        'severity' => 7,
                        'description' => 'Difficulty with linear equations',
                        'recommendation' => 'Practice solving linear equations daily',
                    ]
                ],
                'overall_score' => 75,
            ],
            'quiz_recommendation' => [
                'recommendation_id' => 'qr-12345',
                'questions' => [
                    [
                        'id' => 'q-1',
                        'question_text' => 'Solve for x: 2x + 5 = 13',
                        'options' => ['x = 4', 'x = 6', 'x = 8', 'x = 9'],
                        'difficulty_indicator' => 'medium',
                    ]
                ],
                'estimated_duration' => 10,
            ],
            'progress_overview' => [
                'overall_score' => 78,
                'improvement_trend' => 'improving',
                'current_streak' => 5,
                'total_quizzes_completed' => 25,
            ],
        ]);
    })->name('samples');
});

// WebSocket endpoints for real-time features (if implemented)
Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    'auth:sanctum',
])->prefix('api/ai/realtime')->name('api.ai.realtime.')->group(function () {
    
    // Training progress updates
    Route::get('/training-progress/{trainingId}', function ($trainingId) {
        return response()->json([
            'message' => 'Real-time training progress endpoint',
            'training_id' => $trainingId,
            'status' => 'This would be implemented with WebSockets or Server-Sent Events',
        ]);
    })->name('training_progress');
    
    // Live quiz feedback
    Route::get('/quiz-feedback/{recommendationId}', function ($recommendationId) {
        return response()->json([
            'message' => 'Real-time quiz feedback endpoint',
            'recommendation_id' => $recommendationId,
            'status' => 'This would provide live feedback during quiz taking',
        ]);
    })->name('quiz_feedback');
});

// Webhook endpoints for external integrations
Route::middleware([
    'api',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    'throttle:webhook',
])->prefix('api/ai/webhooks')->name('api.ai.webhooks.')->group(function () {
    
    // Training completion webhook
    Route::post('/training-complete', function () {
        return response()->json([
            'message' => 'Training completion webhook received',
            'status' => 'processed',
        ]);
    })->name('training_complete');
    
    // External analytics webhook
    Route::post('/analytics-update', function () {
        return response()->json([
            'message' => 'Analytics update webhook received',
            'status' => 'processed',
        ]);
    })->name('analytics_update');
});

// Development and testing endpoints (only in development)
if (app()->environment(['local', 'testing'])) {
    Route::middleware([
        'api',
        InitializeTenancyByDomain::class,
        PreventAccessFromCentralDomains::class,
    ])->prefix('api/ai/dev')->name('api.ai.dev.')->group(function () {
        
        // Generate test data
        Route::post('/generate-test-data', function () {
            return response()->json([
                'message' => 'Test data generation endpoint (development only)',
                'status' => 'This would generate mock data for testing',
            ]);
        })->name('generate_test_data');
        
        // Reset user progress (for testing)
        Route::post('/reset-progress/{userId}', function ($userId) {
            return response()->json([
                'message' => 'Progress reset endpoint (development only)',
                'user_id' => $userId,
                'status' => 'This would reset user progress for testing',
            ]);
        })->name('reset_progress');
        
        // Simulate AI service responses
        Route::get('/simulate/{service}', function ($service) {
            return response()->json([
                'message' => 'AI service simulation endpoint (development only)',
                'service' => $service,
                'status' => 'This would return mock AI service responses',
            ]);
        })->name('simulate');
    });
}