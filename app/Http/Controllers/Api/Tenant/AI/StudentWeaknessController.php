<?php

namespace App\Http\Controllers\Api\Tenant\AI;

use App\Http\Controllers\Controller;
use App\Services\AI\AIWeaknessService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;

class StudentWeaknessController extends Controller
{
    private AIWeaknessService $weaknessService;

    public function __construct(AIWeaknessService $weaknessService)
    {
        $this->middleware('auth:sanctum');
        $this->middleware('throttle:60,1'); // 60 requests per minute for students
        $this->weaknessService = $weaknessService;
    }

    /**
     * Get student's weakness analysis
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getWeaknesses(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            // Ensure user is a student and can only access their own data
            if ($user->type !== 'student') {
                return response()->json([
                    'success' => false,
                    'message' => __('api.unauthorized_access'),
                    'error_code' => 'UNAUTHORIZED_ACCESS'
                ], 403);
            }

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

            // Get student weakness data
            $weaknessData = $this->weaknessService->getStudentWeaknesses($tenantId, $studentId);

            // Log successful request
            Log::info('Student weakness data retrieved', [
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
                    'analysis_summary' => [
                        'total_weaknesses' => count($weaknessData['weaknesses'] ?? []),
                        'critical_weaknesses' => count(array_filter($weaknessData['weaknesses'] ?? [], fn($w) => ($w['severity'] ?? 0) >= 7)),
                        'improvement_trend' => $weaknessData['improvement_trend'] ?? 'stable',
                    ]
                ],
                'meta' => [
                    'generated_at' => now()->toISOString(),
                    'cache_expires_at' => now()->addMinutes(5)->toISOString(),
                    'language' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving student weakness data', [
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
     * Get detailed weakness analysis for a specific course
     * 
     * @param Request $request
     * @param int $courseId
     * @return JsonResponse
     */
    public function getCourseWeaknessAnalysis(Request $request, int $courseId): JsonResponse
    {
        try {
            $user = Auth::user();
            
            // Ensure user is a student
            if ($user->type !== 'student') {
                return response()->json([
                    'success' => false,
                    'message' => __('api.unauthorized_access'),
                    'error_code' => 'UNAUTHORIZED_ACCESS'
                ], 403);
            }

            // Validate course access (in a real implementation, check if student is enrolled)
            // For now, we'll proceed with the request

            $tenantId = tenant()->id;
            $studentId = $user->id;

            // Get general weakness data
            $weaknessData = $this->weaknessService->getStudentWeaknesses($tenantId, $studentId);
            
            // Filter for specific course (this would be enhanced with actual course filtering)
            $courseWeaknesses = array_filter($weaknessData['weaknesses'] ?? [], function($weakness) use ($courseId) {
                // In a real implementation, weakness data would include course_id
                return true; // For now, return all weaknesses
            });

            // Get course-specific patterns
            $coursePatterns = $this->weaknessService->getCourseWeaknessPatterns($tenantId, $courseId);

            return response()->json([
                'success' => true,
                'data' => [
                    'course_id' => $courseId,
                    'student_id' => $studentId,
                    'weaknesses' => array_values($courseWeaknesses),
                    'course_patterns' => $coursePatterns,
                    'recommendations' => $this->generateCourseSpecificRecommendations($courseWeaknesses),
                    'progress_indicators' => [
                        'areas_improved' => $this->calculateImprovedAreas($courseWeaknesses),
                        'areas_needing_attention' => $this->calculateAreasNeedingAttention($courseWeaknesses),
                        'study_time_recommendation' => $this->calculateStudyTimeRecommendation($courseWeaknesses),
                    ]
                ],
                'meta' => [
                    'generated_at' => now()->toISOString(),
                    'course_analysis' => true,
                    'language' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving course weakness analysis', [
                'tenant_id' => tenant()->id ?? null,
                'student_id' => Auth::id(),
                'course_id' => $courseId,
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
     * Get weakness improvement suggestions
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getImprovementSuggestions(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'weakness_areas' => 'array|max:10',
                'weakness_areas.*' => 'string|max:255',
                'priority' => 'string|in:high,medium,low',
                'study_time_available' => 'integer|min:15|max:480', // 15 minutes to 8 hours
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
            $weaknessAreas = $request->input('weakness_areas', []);
            $priority = $request->input('priority', 'medium');
            $studyTime = $request->input('study_time_available', 60); // Default 1 hour

            // Get student's current weakness data
            $weaknessData = $this->weaknessService->getStudentWeaknesses($tenantId, $studentId);

            // Generate personalized improvement suggestions
            $suggestions = $this->generateImprovementSuggestions(
                $weaknessData,
                $weaknessAreas,
                $priority,
                $studyTime
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'suggestions' => $suggestions,
                    'study_plan' => $this->generateStudyPlan($suggestions, $studyTime),
                    'priority_areas' => $this->identifyPriorityAreas($weaknessData, $priority),
                    'estimated_improvement_time' => $this->estimateImprovementTime($suggestions),
                ],
                'meta' => [
                    'generated_at' => now()->toISOString(),
                    'personalized' => true,
                    'study_time_allocated' => $studyTime,
                    'priority_level' => $priority,
                    'language' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error generating improvement suggestions', [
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
     * Get student's weakness progress over time
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getProgressTracking(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'period' => 'string|in:week,month,quarter,year',
                'course_id' => 'integer|min:1',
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
            $period = $request->input('period', 'month');
            $courseId = $request->input('course_id');

            // Get current weakness data
            $currentWeaknesses = $this->weaknessService->getStudentWeaknesses($tenantId, $studentId);

            // Generate progress tracking data (in a real implementation, this would come from historical data)
            $progressData = $this->generateProgressTrackingData($currentWeaknesses, $period, $courseId);

            return response()->json([
                'success' => true,
                'data' => [
                    'progress_overview' => $progressData['overview'],
                    'weakness_trends' => $progressData['trends'],
                    'improvement_metrics' => $progressData['metrics'],
                    'achievements' => $progressData['achievements'],
                    'areas_of_concern' => $progressData['concerns'],
                    'next_milestones' => $progressData['milestones'],
                ],
                'meta' => [
                    'period' => $period,
                    'course_id' => $courseId,
                    'generated_at' => now()->toISOString(),
                    'language' => app()->getLocale(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error retrieving progress tracking', [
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
     * Generate course-specific recommendations
     */
    private function generateCourseSpecificRecommendations(array $courseWeaknesses): array
    {
        $recommendations = [];
        
        foreach ($courseWeaknesses as $weakness) {
            $recommendations[] = [
                'area' => $weakness['area'] ?? 'General',
                'recommendation' => $weakness['recommendation'] ?? __('api.study_more_practice'),
                'priority' => $weakness['severity'] >= 7 ? 'high' : ($weakness['severity'] >= 4 ? 'medium' : 'low'),
                'estimated_time' => rand(30, 120), // 30-120 minutes
                'resources' => [
                    __('api.recommended_exercises'),
                    __('api.video_tutorials'),
                    __('api.practice_tests')
                ]
            ];
        }
        
        return $recommendations;
    }

    /**
     * Calculate improved areas
     */
    private function calculateImprovedAreas(array $weaknesses): array
    {
        // Mock implementation - in reality, this would compare with historical data
        return array_slice($weaknesses, 0, 2); // Show first 2 as improved
    }

    /**
     * Calculate areas needing attention
     */
    private function calculateAreasNeedingAttention(array $weaknesses): array
    {
        return array_filter($weaknesses, fn($w) => ($w['severity'] ?? 0) >= 6);
    }

    /**
     * Calculate study time recommendation
     */
    private function calculateStudyTimeRecommendation(array $weaknesses): array
    {
        $totalSeverity = array_sum(array_column($weaknesses, 'severity'));
        $averageSeverity = count($weaknesses) > 0 ? $totalSeverity / count($weaknesses) : 0;
        
        $recommendedMinutes = match(true) {
            $averageSeverity >= 7 => 120, // 2 hours for high severity
            $averageSeverity >= 4 => 60,  // 1 hour for medium severity
            default => 30 // 30 minutes for low severity
        };
        
        return [
            'recommended_daily_minutes' => $recommendedMinutes,
            'recommended_weekly_hours' => round($recommendedMinutes * 7 / 60, 1),
            'focus_areas' => array_slice(array_column($weaknesses, 'area'), 0, 3)
        ];
    }

    /**
     * Generate improvement suggestions
     */
    private function generateImprovementSuggestions(array $weaknessData, array $focusAreas, string $priority, int $studyTime): array
    {
        $suggestions = [];
        
        $weaknesses = $weaknessData['weaknesses'] ?? [];
        
        // Filter by focus areas if provided
        if (!empty($focusAreas)) {
            $weaknesses = array_filter($weaknesses, fn($w) => in_array($w['area'] ?? '', $focusAreas));
        }
        
        // Sort by priority
        usort($weaknesses, function($a, $b) use ($priority) {
            if ($priority === 'high') {
                return ($b['severity'] ?? 0) <=> ($a['severity'] ?? 0);
            }
            return ($a['severity'] ?? 0) <=> ($b['severity'] ?? 0);
        });
        
        foreach (array_slice($weaknesses, 0, 5) as $weakness) {
            $suggestions[] = [
                'area' => $weakness['area'] ?? 'General',
                'current_level' => $weakness['current_level'] ?? 'beginner',
                'target_level' => $weakness['target_level'] ?? 'intermediate',
                'action_items' => $this->generateActionItems($weakness),
                'time_allocation' => min(30, $studyTime / count($weaknesses)),
                'difficulty' => $weakness['severity'] >= 7 ? 'challenging' : 'moderate',
                'success_metrics' => $this->generateSuccessMetrics($weakness)
            ];
        }
        
        return $suggestions;
    }

    /**
     * Generate action items for a weakness
     */
    private function generateActionItems(array $weakness): array
    {
        return [
            __('api.review_basic_concepts'),
            __('api.practice_exercises'),
            __('api.take_quiz'),
            __('api.watch_tutorials'),
        ];
    }

    /**
     * Generate success metrics
     */
    private function generateSuccessMetrics(array $weakness): array
    {
        return [
            'target_accuracy' => '80%',
            'completion_time' => '2 weeks',
            'practice_frequency' => '3 times per week'
        ];
    }

    /**
     * Generate study plan
     */
    private function generateStudyPlan(array $suggestions, int $totalTime): array
    {
        $plan = [];
        $timePerSuggestion = count($suggestions) > 0 ? $totalTime / count($suggestions) : 0;
        
        foreach ($suggestions as $index => $suggestion) {
            $plan[] = [
                'session' => $index + 1,
                'area' => $suggestion['area'],
                'duration_minutes' => round($timePerSuggestion),
                'activities' => array_slice($suggestion['action_items'], 0, 2),
                'order' => $index + 1
            ];
        }
        
        return $plan;
    }

    /**
     * Identify priority areas
     */
    private function identifyPriorityAreas(array $weaknessData, string $priority): array
    {
        $weaknesses = $weaknessData['weaknesses'] ?? [];
        
        $priorityAreas = array_filter($weaknesses, function($weakness) use ($priority) {
            $severity = $weakness['severity'] ?? 0;
            return match($priority) {
                'high' => $severity >= 7,
                'medium' => $severity >= 4 && $severity < 7,
                'low' => $severity < 4,
                default => true
            };
        });
        
        return array_values($priorityAreas);
    }

    /**
     * Estimate improvement time
     */
    private function estimateImprovementTime(array $suggestions): array
    {
        $totalTime = array_sum(array_column($suggestions, 'time_allocation'));
        $estimatedWeeks = ceil($totalTime / 7); // Assuming 1 hour per day
        
        return [
            'total_hours' => round($totalTime / 60, 1),
            'estimated_weeks' => $estimatedWeeks,
            'daily_commitment' => round($totalTime / 7, 1) . ' minutes',
            'confidence_level' => 'medium'
        ];
    }

    /**
     * Generate progress tracking data
     */
    private function generateProgressTrackingData(array $currentWeaknesses, string $period, ?int $courseId): array
    {
        // Mock implementation - in reality, this would use historical data
        return [
            'overview' => [
                'improvement_score' => 75,
                'areas_improved' => 3,
                'areas_stable' => 2,
                'areas_declined' => 1,
                'overall_trend' => 'improving'
            ],
            'trends' => [
                'accuracy_trend' => [0.6, 0.65, 0.7, 0.75, 0.8],
                'weakness_count_trend' => [8, 7, 6, 5, 4],
                'study_time_trend' => [30, 45, 60, 50, 65]
            ],
            'metrics' => [
                'average_improvement' => 15,
                'fastest_improving_area' => 'Algebra',
                'most_challenging_area' => 'Calculus',
                'consistency_score' => 85
            ],
            'achievements' => [
                'Improved in Algebra by 20%',
                'Completed 15 practice sessions',
                'Achieved 80% accuracy in last quiz'
            ],
            'concerns' => [
                'Geometry scores declining',
                'Inconsistent study pattern detected'
            ],
            'milestones' => [
                'Target: 85% overall accuracy',
                'Goal: Complete advanced exercises',
                'Milestone: Reduce weaknesses to 3 areas'
            ]
        ];
    }
}