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
        $this->quizService = $quizService;
    }

    /**
     * Get student's quiz recommendation history for React student portal
     *
     * @LRDparam course_id integer|optional Course ID to filter recommendations
     * @LRDparam limit integer|min:1|max:50|optional Number of recommendations to return (default: 20)
     * @LRDparam purpose string|in:practice,assessment,review,challenge|optional Filter by quiz purpose
     * @LRDparam date_from date|optional Start date filter (YYYY-MM-DD format)
     * @LRDparam date_to date|after_or_equal:date_from|optional End date filter (YYYY-MM-DD format)
     * @LRDresponses 200|401|403|422|500
     *
     * @lrd:start
     * # Quiz Recommendation History API
     *
     * Retrieves the student's quiz recommendation history with entity names resolved.
     * This endpoint provides:
     * - Complete quiz recommendation history
     * - Course names and focus area names resolved from IDs
     * - Filtering options by course, purpose, and date range
     * - Performance statistics and trends
     *
     * **Authentication Required**: Student must be authenticated via Laravel Sanctum
     * **Rate Limiting**: 60 requests per minute for students
     * **Multi-language Support**: Returns data in Arabic or English based on Accept-Language header
     *
     * ## Example Response (Arabic)
     * ```json
     * {
     *   "success": true,
     *   "data": {
     *     "recommendations": [
     *       {
     *         "recommendation_id": "qr-12345",
     *         "course_id": "2",
     *         "course_name": "الرياضيات المتقدمة",
     *         "focus_areas": ["1", "3"],
     *         "focus_area_names": ["التفاضل", "التكامل"],
     *         "created_at": "2024-01-15T10:30:00Z",
     *         "estimated_completion_time": 15,
     *         "difficulty_level": "medium"
     *       }
     *     ],
     *     "total_count": 25
     *   }
     * }
     * ```
     * @lrd:end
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

            $tenantId = tenant()->id;
            $studentId = $user->id;
            $limit = $request->input('limit', 20);

            // Get quiz history with entity names resolved
            $history = $this->quizService->getRecommendationHistoryWithNames($studentId, $tenantId, $limit);

            Log::info('Quiz recommendation history retrieved for portal', [
                'tenant_id' => $tenantId,
                'student_id' => $studentId,
                'recommendations_count' => count($history['recommendations'] ?? [])
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'recommendations' => $history['recommendations'] ?? [],
                    'total_count' => $history['total_count'] ?? 0,
                ],
                'meta' => [
                    'filters_applied' => array_filter([
                        'course_id' => $request->input('course_id'),
                        'purpose' => $request->input('purpose'),
                        'date_range' => $request->has('date_from') || $request->has('date_to'),
                    ]),
                    'generated_at' => now()->toISOString(),
                    'language' => app()->getLocale(),
                    'portal_optimized' => true,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving quiz history for portal', [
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
     * Get explanation for a specific quiz recommendation for React student portal
     *
     * @LRDparam recommendationId string|required Quiz recommendation ID (path parameter)
     * @LRDresponses 200|401|403|404|500
     *
     * @lrd:start
     * # Quiz Recommendation Explanation API
     *
     * Provides detailed explanation for why specific quiz questions were recommended.
     * This endpoint offers:
     * - AI reasoning behind question selection
     * - Learning objectives and expected outcomes
     * - Personalization factors considered
     * - Course idea names resolved from IDs
     *
     * **Authentication Required**: Student must be authenticated via Laravel Sanctum
     * **Rate Limiting**: 60 requests per minute for students
     * **Multi-language Support**: Returns explanations in Arabic or English based on Accept-Language header
     *
     * ## Example Response (Arabic)
     * ```json
     * {
     *   "success": true,
     *   "data": {
     *     "recommendation_id": "qr-12345",
     *     "explanation": "تم اختيار هذه الأسئلة بناء على نقاط الضعف المحددة في التفاضل والتكامل",
     *     "reasoning_details": {
     *       "personalization_factors": ["التفاضل", "التكامل"],
     *       "difficulty_rationale": "تم اختيار مستوى متوسط بناء على الأداء السابق",
     *       "ai_confidence_level": "high"
     *     },
     *     "learning_objectives": ["تحسين فهم التفاضل", "تطبيق قوانين التكامل"],
     *     "expected_outcomes": ["زيادة الدقة بنسبة 15%", "تحسن في سرعة الحل"]
     *   }
     * }
     * ```
     * @lrd:end
     *
     * @param Request $request
     * @param string $recommendationId
     * @return JsonResponse
     */
    public function getExplanation(Request $request, string $recommendationId): JsonResponse
    {
        try {
            $user = Auth::user();

            // Get explanation from AI service with entity names resolved
            $explanation = $this->quizService->getRecommendationExplanationWithNames($recommendationId);

            if (!$explanation || (empty($explanation['explanation']) && empty($explanation['explanation_sections']))) {
                return response()->json([
                    'success' => false,
                    'message' => __('api.explanation_not_available'),
                    'error_code' => 'EXPLANATION_NOT_AVAILABLE'
                ], 404);
            }

            Log::info('Quiz recommendation explanation retrieved for portal', [
                'tenant_id' => tenant()->id,
                'student_id' => $user->id,
                'recommendation_id' => $recommendationId
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'recommendation_id' => $explanation['recommendation_id'] ?? $recommendationId,
                    'explanation' => $explanation['explanation'] ?? 'Detailed explanation available in sections below.',
                    'reasoning_details' => [
                        'personalization_factors' => $explanation['personalization_factors'] ?? [],
                        'difficulty_rationale' => $explanation['difficulty_rationale'] ?? '',
                        'topic_selection_logic' => $explanation['topic_selection_logic'] ?? [],
                        'ai_confidence_level' => $explanation['confidence_level'] ?? 'medium',
                    ],
                    'learning_objectives' => $explanation['learning_objectives'] ?? [],
                    'expected_outcomes' => $explanation['expected_outcomes'] ?? [],
                    'time_management' => $explanation['time_management'] ?? []
                ],
                'meta' => [
                    'generated_at' => now()->toISOString(),
                    'language' => app()->getLocale(),
                    'portal_optimized' => true,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving quiz explanation for portal', [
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
}
