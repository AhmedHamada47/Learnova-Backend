<?php

namespace App\Http\Controllers\Api\Tenant\AI;

use App\Http\Controllers\Controller;
use App\Services\AI\AIQuizService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;

class StudentQuizController extends Controller
{
    private AIQuizService $quizService;

    public function __construct(AIQuizService $quizService)
    {
        $this->middleware('auth:sanctum');
        $this->middleware('throttle:60,1'); // 60 requests per minute for students
        $this->quizService = $quizService;
    }

    /**
     * Get quiz recommendations for the authenticated student
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getRecommendations(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'course_id' => 'required|integer|min:1',
                'question_count' => 'integer|min:1|max:20',
                'difficulty_preference' => 'string|in:adaptive,easy,medium,hard',
                'purpose' => 'string|in:practice,assessment,review,challenge',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => __('api.validation_error'),
                    'errors' => $validator->errors(),
                    'error_code' => 'VALIDATION_ERROR'
                ], 422);
            }

            $user = Auth::user();
            
            // Ensure user is a student
            if ($user->type !== 'student') {
                return response()->json([
                    'success' => false,
                    'message' => __('api.unauthorized_access'),
                    'error_code' => 'UNAUTHORIZED_ACCESS'
                ], 403);
            }

            // Rate limiting per student for quiz requests
            $key = 'student-quiz-request:' . $user->id;
            if (RateLimiter::tooManyAttempts($key, 10)) { // 10 quiz requests per hour
                return response()->json([
                    'success' => false,
                    'message' => __('api.quiz_rate_limit_exceeded'),
                    'error_code' => 'QUIZ_RATE_LIMIT_EXCEEDED'
                ], 429);
            }

            RateLimiter::hit($key, 3600); // 1 hour decay

            $tenantId = tenant()->id;
            $studentId = $user->id;
            $courseId = $request->input('course_id');
            $questionCount = $request->input('question_count', 5);
            $difficultyPreference = $request->input('difficulty_preference', 'adaptive');
            $purpose = $request->input('purpose', 'practice');

            // Get quiz recommendation
            $recommendation = $this->quizService->getQuizRecommendation(
                $tenantId,
                $studentId,
                $courseId,
                $questionCount,
                $difficultyPreference,
                $purpose
            );

            if (!$recommendation || empty($recommendation['questions'])) {
                return response()->json([
                    'success' => false,
                    'message' => __('api.no_quiz_available'),
                    'error_code' => 'NO_QUIZ_AVAILABLE'
                ], 404);
            }

            // Log successful recommendation
            Log::info('Quiz recommendation generated', [
                'tenant_id' => $tenantId,
                'student_id' => $studentId,
                'course_id' => $courseId,
                'question_count' => count($recommendation['questions']),
                'recommendation_id' => $recommendation['recommendation_id'] ?? null
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'recommendation_id' => $recommendation['recommendation_id'],
                    'questions' => $this->formatQuestionsForStudent($recommendation['questions']),
                    'quiz_metadata' => [
                        'course_id' => $courseId,
                        'total_questions' => count($recommendation['questions']),
                        'estimated_duration' => $this->calculateEstimatedDuration($recommendation['questions']),
                        'difficulty_level' => $recommendation['difficulty_level'] ?? $difficultyPreference,
                        'purpose' => $purpose,
                        'adaptive_scoring' => $difficultyPreference === 'adaptive',
                    ],
                    'instructions' => [
                        'time_limit_per_question' => 120, // 2 minutes default
                        'can_skip_questions' => $purpose === 'practice',
                        'immediate_feedback' => $purpose === 'practice',
                        'show_explanations' => $purpose !== 'assessment',
                    ],
                    'ai_insights' => [
                        'personalization_level' => $recommendation['personalization_level'] ?? 'medium',
                        'weakness_targeting' => $recommendation['weakness_targeting'] ?? false,
                        'difficulty_adaptation' => $recommendation['difficulty_adaptation'] ?? false,
                        'reasoning' => $recommendation['reasoning'] ?? null,
                    ]
                ],
                'meta' => [
                    'generated_at' => now()->toISOString(),
                    'expires_at' => now()->addHours(2)->toISOString(), // Quiz expires in 2 hours
                    'language' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error generating quiz recommendation', [
                'tenant_id' => tenant()->id ?? null,
                'student_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('api.server_error'),
                'error_code' => 'SERVER_ERROR'
            ], 500);
        }
    }

    /**
     * Submit quiz answers and get immediate feedback
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function submitAnswers(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'recommendation_id' => 'required|string',
                'answers' => 'required|array|min:1',
                'answers.*.question_id' => 'required|string',
                'answers.*.answer' => 'required',
                'answers.*.time_taken' => 'integer|min:0|max:600', // Max 10 minutes per question
                'completion_time' => 'integer|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => __('api.validation_error'),
                    'errors' => $validator->errors(),
                    'error_code' => 'VALIDATION_ERROR'
                ], 422);
            }

            $user = Auth::user();
            
            if ($user->type !== 'student') {
                return response()->json([
                    'success' => false,
                    'message' => __('api.unauthorized_access'),
                    'error_code' => 'UNAUTHORIZED_ACCESS'
                ], 403);
            }

            $tenantId = tenant()->id;
            $studentId = $user->id;
            $recommendationId = $request->input('recommendation_id');
            $answers = $request->input('answers');
            $completionTime = $request->input('completion_time', 0);

            // Submit answers to AI service
            $result = $this->quizService->submitQuizAnswers(
                $tenantId,
                $studentId,
                $recommendationId,
                $answers,
                $completionTime
            );

            if (!$result || !($result['success'] ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? __('api.submission_failed'),
                    'error_code' => 'SUBMISSION_FAILED'
                ], 400);
            }

            // Log successful submission
            Log::info('Quiz answers submitted', [
                'tenant_id' => $tenantId,
                'student_id' => $studentId,
                'recommendation_id' => $recommendationId,
                'answers_count' => count($answers),
                'completion_time' => $completionTime
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'submission_id' => $result['submission_id'],
                    'score' => [
                        'correct_answers' => $result['correct_answers'] ?? 0,
                        'total_questions' => $result['total_questions'] ?? count($answers),
                        'accuracy_percentage' => $result['accuracy_percentage'] ?? 0,
                        'points_earned' => $result['points_earned'] ?? 0,
                        'max_points' => $result['max_points'] ?? 0,
                    ],
                    'feedback' => [
                        'overall_performance' => $result['overall_performance'] ?? 'good',
                        'strengths' => $result['strengths'] ?? [],
                        'areas_for_improvement' => $result['areas_for_improvement'] ?? [],
                        'personalized_message' => $result['personalized_message'] ?? '',
                    ],
                    'detailed_results' => $this->formatDetailedResults($result['question_results'] ?? []),
                    'next_steps' => [
                        'recommended_study_areas' => $result['recommended_study_areas'] ?? [],
                        'next_quiz_suggestion' => $result['next_quiz_suggestion'] ?? null,
                        'improvement_plan' => $result['improvement_plan'] ?? [],
                    ]
                ],
                'meta' => [
                    'submitted_at' => now()->toISOString(),
                    'language' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error submitting quiz answers', [
                'tenant_id' => tenant()->id ?? null,
                'student_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('api.server_error'),
                'error_code' => 'SERVER_ERROR'
            ], 500);
        }
    }

    /**
     * Get student's quiz history
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getHistory(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'course_id' => 'integer|min:1',
                'limit' => 'integer|min:1|max:50',
                'purpose' => 'string|in:practice,assessment,review,challenge',
                'date_from' => 'date',
                'date_to' => 'date|after_or_equal:date_from',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => __('api.validation_error'),
                    'errors' => $validator->errors(),
                    'error_code' => 'VALIDATION_ERROR'
                ], 422);
            }

            $user = Auth::user();
            
            if ($user->type !== 'student') {
                return response()->json([
                    'success' => false,
                    'message' => __('api.unauthorized_access'),
                    'error_code' => 'UNAUTHORIZED_ACCESS'
                ], 403);
            }

            $tenantId = tenant()->id;
            $studentId = $user->id;
            $courseId = $request->input('course_id');
            $limit = $request->input('limit', 20);

            // Get quiz history
            $history = $this->quizService->getStudentQuizHistory(
                $tenantId,
                $studentId,
                $courseId,
                $limit
            );

            // Calculate statistics
            $statistics = $this->calculateHistoryStatistics($history);

            return response()->json([
                'success' => true,
                'data' => [
                    'quiz_history' => $this->formatHistoryForStudent($history),
                    'statistics' => $statistics,
                    'progress_indicators' => [
                        'improvement_trend' => $this->calculateImprovementTrend($history),
                        'consistency_score' => $this->calculateConsistencyScore($history),
                        'strength_areas' => $this->identifyStrengthAreas($history),
                        'growth_areas' => $this->identifyGrowthAreas($history),
                    ]
                ],
                'meta' => [
                    'total_records' => count($history),
                    'filters_applied' => array_filter([
                        'course_id' => $courseId,
                        'purpose' => $request->input('purpose'),
                        'date_range' => $request->has('date_from') || $request->has('date_to'),
                    ]),
                    'generated_at' => now()->toISOString(),
                    'language' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving quiz history', [
                'tenant_id' => tenant()->id ?? null,
                'student_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('api.server_error'),
                'error_code' => 'SERVER_ERROR'
            ], 500);
        }
    }

    /**
     * Get explanation for a specific quiz recommendation
     * 
     * @param Request $request
     * @param string $recommendationId
     * @return JsonResponse
     */
    public function getExplanation(Request $request, string $recommendationId): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if ($user->type !== 'student') {
                return response()->json([
                    'success' => false,
                    'message' => __('api.unauthorized_access'),
                    'error_code' => 'UNAUTHORIZED_ACCESS'
                ], 403);
            }

            $tenantId = tenant()->id;

            // Get explanation from AI service
            $explanation = $this->quizService->getRecommendationExplanation($tenantId, $recommendationId);

            if (!$explanation || empty($explanation['explanation'])) {
                return response()->json([
                    'success' => false,
                    'message' => __('api.explanation_not_available'),
                    'error_code' => 'EXPLANATION_NOT_AVAILABLE'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'recommendation_id' => $recommendationId,
                    'explanation' => $explanation['explanation'],
                    'reasoning_details' => [
                        'personalization_factors' => $explanation['personalization_factors'] ?? [],
                        'difficulty_rationale' => $explanation['difficulty_rationale'] ?? '',
                        'topic_selection_logic' => $explanation['topic_selection_logic'] ?? '',
                        'ai_confidence_level' => $explanation['confidence_level'] ?? 'medium',
                    ],
                    'learning_objectives' => $explanation['learning_objectives'] ?? [],
                    'expected_outcomes' => $explanation['expected_outcomes'] ?? []
                ],
                'meta' => [
                    'generated_at' => now()->toISOString(),
                    'language' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving quiz explanation', [
                'tenant_id' => tenant()->id ?? null,
                'student_id' => Auth::id(),
                'recommendation_id' => $recommendationId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('api.server_error'),
                'error_code' => 'SERVER_ERROR'
            ], 500);
        }
    }

    /**
     * Get quick practice quiz (simplified endpoint for immediate practice)
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getQuickPractice(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'course_id' => 'required|integer|min:1',
                'topic' => 'string|max:255',
                'difficulty' => 'string|in:easy,medium,hard',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => __('api.validation_error'),
                    'errors' => $validator->errors(),
                    'error_code' => 'VALIDATION_ERROR'
                ], 422);
            }

            $user = Auth::user();
            
            if ($user->type !== 'student') {
                return response()->json([
                    'success' => false,
                    'message' => __('api.unauthorized_access'),
                    'error_code' => 'UNAUTHORIZED_ACCESS'
                ], 403);
            }

            // Rate limiting for quick practice
            $key = 'student-quick-practice:' . $user->id;
            if (RateLimiter::tooManyAttempts($key, 20)) { // 20 quick practice sessions per hour
                return response()->json([
                    'success' => false,
                    'message' => __('api.quick_practice_rate_limit_exceeded'),
                    'error_code' => 'QUICK_PRACTICE_RATE_LIMIT_EXCEEDED'
                ], 429);
            }

            RateLimiter::hit($key, 3600);

            $tenantId = tenant()->id;
            $studentId = $user->id;
            $courseId = $request->input('course_id');
            $difficulty = $request->input('difficulty', 'medium');

            // Get quick practice recommendation (3 questions, practice mode)
            $recommendation = $this->quizService->getQuizRecommendation(
                $tenantId,
                $studentId,
                $courseId,
                3, // Always 3 questions for quick practice
                $difficulty,
                'practice'
            );

            if (!$recommendation || empty($recommendation['questions'])) {
                return response()->json([
                    'success' => false,
                    'message' => __('api.no_quick_practice_available'),
                    'error_code' => 'NO_QUICK_PRACTICE_AVAILABLE'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'recommendation_id' => $recommendation['recommendation_id'],
                    'questions' => $this->formatQuestionsForStudent($recommendation['questions']),
                    'quick_practice_config' => [
                        'time_limit_per_question' => 60, // 1 minute for quick practice
                        'immediate_feedback' => true,
                        'show_explanations' => true,
                        'can_retry' => true,
                        'casual_mode' => true,
                    ]
                ],
                'meta' => [
                    'mode' => 'quick_practice',
                    'generated_at' => now()->toISOString(),
                    'language' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error generating quick practice', [
                'tenant_id' => tenant()->id ?? null,
                'student_id' => Auth::id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => __('api.server_error'),
                'error_code' => 'SERVER_ERROR'
            ], 500);
        }
    }

    /**
     * Format questions for student consumption (hide sensitive data)
     */
    private function formatQuestionsForStudent(array $questions): array
    {
        return array_map(function ($question) {
            return [
                'id' => $question['id'],
                'question_text' => $question['question_text'] ?? $question['text'],
                'options' => $question['options'] ?? [],
                'question_type' => $question['type'] ?? 'multiple_choice',
                'points' => $question['points'] ?? 1,
                'time_limit' => $question['time_limit'] ?? 120,
                'topic' => $question['course_idea'] ?? null,
                'difficulty_indicator' => $this->mapDifficultyToIndicator($question['difficulty'] ?? 2),
                // Note: We don't include correct_answer or explanation here for security
            ];
        }, $questions);
    }

    /**
     * Map difficulty level to user-friendly indicator
     */
    private function mapDifficultyToIndicator($difficulty): string
    {
        if (is_numeric($difficulty)) {
            return match((int)$difficulty) {
                1 => 'easy',
                2 => 'medium',
                3 => 'hard',
                default => 'medium'
            };
        }
        
        return strtolower($difficulty);
    }

    /**
     * Calculate estimated duration for quiz
     */
    private function calculateEstimatedDuration(array $questions): int
    {
        $totalTime = 0;
        foreach ($questions as $question) {
            $totalTime += $question['time_limit'] ?? 120; // Default 2 minutes per question
        }
        
        return (int) ($totalTime / 60); // Return in minutes
    }

    /**
     * Format detailed results for student
     */
    private function formatDetailedResults(array $questionResults): array
    {
        return array_map(function ($result) {
            return [
                'question_id' => $result['question_id'],
                'correct' => $result['correct'] ?? false,
                'student_answer' => $result['student_answer'],
                'correct_answer' => $result['correct_answer'] ?? null,
                'explanation' => $result['explanation'] ?? null,
                'points_earned' => $result['points_earned'] ?? 0,
                'time_taken' => $result['time_taken'] ?? 0,
                'difficulty_level' => $this->mapDifficultyToIndicator($result['difficulty'] ?? 2),
                'topic' => $result['topic'] ?? null,
            ];
        }, $questionResults);
    }

    /**
     * Calculate history statistics
     */
    private function calculateHistoryStatistics(array $history): array
    {
        if (empty($history)) {
            return [
                'total_quizzes' => 0,
                'average_accuracy' => 0,
                'total_questions_answered' => 0,
                'improvement_rate' => 0,
            ];
        }

        $totalQuizzes = count($history);
        $totalAccuracy = array_sum(array_column($history, 'accuracy_percentage'));
        $averageAccuracy = $totalAccuracy / $totalQuizzes;
        $totalQuestions = array_sum(array_column($history, 'question_count'));

        return [
            'total_quizzes' => $totalQuizzes,
            'average_accuracy' => round($averageAccuracy, 1),
            'total_questions_answered' => $totalQuestions,
            'best_score' => max(array_column($history, 'accuracy_percentage')),
            'recent_average' => $this->calculateRecentAverage($history),
            'consistency_score' => $this->calculateConsistencyScore($history),
        ];
    }

    /**
     * Calculate recent average (last 5 quizzes)
     */
    private function calculateRecentAverage(array $history): float
    {
        $recent = array_slice($history, -5);
        if (empty($recent)) return 0;
        
        $total = array_sum(array_column($recent, 'accuracy_percentage'));
        return round($total / count($recent), 1);
    }

    /**
     * Calculate improvement trend
     */
    private function calculateImprovementTrend(array $history): string
    {
        if (count($history) < 2) return 'insufficient_data';
        
        $recent = array_slice($history, -5);
        $earlier = array_slice($history, 0, 5);
        
        $recentAvg = array_sum(array_column($recent, 'accuracy_percentage')) / count($recent);
        $earlierAvg = array_sum(array_column($earlier, 'accuracy_percentage')) / count($earlier);
        
        $difference = $recentAvg - $earlierAvg;
        
        if ($difference > 5) return 'improving';
        if ($difference < -5) return 'declining';
        return 'stable';
    }

    /**
     * Calculate consistency score
     */
    private function calculateConsistencyScore(array $history): int
    {
        if (count($history) < 3) return 50; // Default for insufficient data
        
        $scores = array_column($history, 'accuracy_percentage');
        $mean = array_sum($scores) / count($scores);
        $variance = array_sum(array_map(fn($x) => pow($x - $mean, 2), $scores)) / count($scores);
        $standardDeviation = sqrt($variance);
        
        // Convert to 0-100 scale (lower std dev = higher consistency)
        $consistencyScore = max(0, 100 - ($standardDeviation * 2));
        
        return round($consistencyScore);
    }

    /**
     * Identify strength areas
     */
    private function identifyStrengthAreas(array $history): array
    {
        // Mock implementation - in reality, this would analyze topics/areas with high performance
        return ['Algebra', 'Basic Arithmetic'];
    }

    /**
     * Identify growth areas  
     */
    private function identifyGrowthAreas(array $history): array
    {
        // Mock implementation - in reality, this would analyze topics/areas with low performance
        return ['Geometry', 'Word Problems'];
    }

    /**
     * Format history for student display
     */
    private function formatHistoryForStudent(array $history): array
    {
        return array_map(function ($item) {
            return [
                'recommendation_id' => $item['recommendation_id'],
                'course_name' => $item['course_name'] ?? 'Unknown Course',
                'completed_at' => $item['completed_at'],
                'score' => [
                    'accuracy_percentage' => $item['accuracy_percentage'],
                    'correct_answers' => $item['correct_answers'],
                    'total_questions' => $item['question_count'],
                ],
                'difficulty_level' => $item['difficulty_level'] ?? 'medium',
                'purpose' => $item['purpose'] ?? 'practice',
                'time_taken' => $item['completion_time'] ?? 0,
                'performance_indicator' => $this->getPerformanceIndicator($item['accuracy_percentage']),
            ];
        }, $history);
    }

    /**
     * Get performance indicator based on accuracy
     */
    private function getPerformanceIndicator(float $accuracy): string
    {
        return match(true) {
            $accuracy >= 90 => 'excellent',
            $accuracy >= 80 => 'good',
            $accuracy >= 70 => 'satisfactory',
            $accuracy >= 60 => 'needs_improvement',
            default => 'needs_significant_improvement'
        };
    }
}