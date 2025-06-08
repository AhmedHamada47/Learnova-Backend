<?php

namespace App\Http\Controllers\Api\Tenant\AI;

use App\Http\Controllers\Controller;
use App\Services\AI\AIWeaknessService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;

class StudentWeaknessController extends Controller
{
    private AIWeaknessService $weaknessService;

    public function __construct(AIWeaknessService $weaknessService)
    {
        $this->weaknessService = $weaknessService;
    }

    /**
     * Get student's weakness analysis for React student portal
     *
     * @LRDparam none
     * @LRDresponses 200|401|403|429|500
     *
     * @lrd:start
     * # Student Weakness Analysis API
     *
     * This endpoint provides AI-powered weakness analysis for authenticated students.
     * The analysis includes:
     * - Identified weak areas with severity levels
     * - Personalized recommendations for improvement
     * - Course idea names resolved from IDs for better user experience
     * - Overall performance score and trends
     *
     * **Authentication Required**: Student must be authenticated via Laravel Sanctum
     * **Rate Limiting**: 60 requests per minute, 30 requests per hour per student
     * **Multi-language Support**: Returns data in Arabic or English based on Accept-Language header
     *
     * ## Example Response (Arabic)
     * ```json
     * {
     *   "success": true,
     *   "data": {
     *     "student_id": 45,
     *     "weaknesses": [
     *       {
     *         "area": "التفاضل والتكامل",
     *         "severity": 7,
     *         "description": "صعوبة في حل مسائل التفاضل",
     *         "course_idea_name": "التفاضل والتكامل",
     *         "recommendations": ["مراجعة القوانين الأساسية", "حل تمارين إضافية"]
     *       }
     *     ],
     *     "overall_score": 75,
     *     "recommendations": ["التركيز على الرياضيات", "زيادة وقت الدراسة"]
     *   }
     * }
     * ```
     * @lrd:end
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getWeaknesses(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();

            // Rate limiting per student
            $key = 'student-weakness:' . $user->id;
            if (RateLimiter::tooManyAttempts($key, 30)) { // 30 requests per hour per student
                return response()->json([
                    'success' => false,
                    'message' => __('api.rate_limit_exceeded'),
                    'error_code' => 'RATE_LIMIT_EXCEEDED'
                ], 429);
            }

            RateLimiter::hit($key, 3600); // 1 hour decay

            $tenantId = tenant()->id;
            $studentId = $user->id;

            // Get student weakness data with entity names resolved
            $weaknessData = $this->weaknessService->getStudentWeaknessesWithNames($tenantId, $studentId);

            // Log successful request
            Log::info('Student weakness data retrieved for portal', [
                'tenant_id' => $tenantId,
                'student_id' => $studentId,
                'weaknesses_count' => count($weaknessData['weaknesses'] ?? [])
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'student_id' => $studentId,
                    'weaknesses' => $weaknessData['weaknesses'] ?? [],
                    'recommendations' => $weaknessData['recommendations'] ?? [],
                    'overall_score' => $weaknessData['overall_score'] ?? 0,
                    'last_analysis' => $weaknessData['last_analysis'] ?? null,
                    'improvement_areas' => $weaknessData['improvement_areas'] ?? [],
                ],
                'meta' => [
                    'generated_at' => now()->toISOString(),
                    'language' => app()->getLocale(),
                    'portal_optimized' => true,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving student weakness data for portal', [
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
}
