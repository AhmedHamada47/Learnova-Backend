<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;

class AnalyticsService
{
    private string $baseUrl;
    private int $timeout;
    private int $cacheTimeout;

    public function __construct()
    {
        $this->baseUrl = config('services.analytics.url', 'http://localhost:8001');
        $this->timeout = config('services.analytics.timeout', 10);
        $this->cacheTimeout = config('services.analytics.cache_timeout', 300); // 5 minutes
    }

    /**
     * Get student statistics for dashboard
     */
    public function getStudentStats(int $tenantId, int $studentId = null): array
    {
        $cacheKey = "analytics:student_stats:{$tenantId}:" . ($studentId ?? 'all');
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $studentId) {
            try {
                $url = "{$this->baseUrl}/api/v1/analytics/students";
                $params = ['tenant_id' => $tenantId];
                
                if ($studentId) {
                    $params['student_id'] = $studentId;
                }

                $response = Http::timeout($this->timeout)->get($url, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::warning('Analytics API failed for student stats', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return $this->getDefaultStudentStats();
            } catch (Exception $e) {
                Log::error('Analytics service connection failed for student stats', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId
                ]);

                return $this->getDefaultStudentStats();
            }
        });
    }

    /**
     * Get course analytics data
     */
    public function getCourseAnalytics(int $tenantId, int $courseId = null): array
    {
        $cacheKey = "analytics:course_analytics:{$tenantId}:" . ($courseId ?? 'all');
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $courseId) {
            try {
                $url = "{$this->baseUrl}/api/v1/analytics/courses";
                $params = ['tenant_id' => $tenantId];
                
                if ($courseId) {
                    $params['course_id'] = $courseId;
                }

                $response = Http::timeout($this->timeout)->get($url, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::warning('Analytics API failed for course analytics', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return $this->getDefaultCourseAnalytics();
            } catch (Exception $e) {
                Log::error('Analytics service connection failed for course analytics', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId
                ]);

                return $this->getDefaultCourseAnalytics();
            }
        });
    }

    /**
     * Get performance metrics
     */
    public function getPerformanceMetrics(int $tenantId, int $studentId = null): array
    {
        $cacheKey = "analytics:performance:{$tenantId}:" . ($studentId ?? 'all');
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $studentId) {
            try {
                $url = "{$this->baseUrl}/api/v1/analytics/performance";
                $params = ['tenant_id' => $tenantId];
                
                if ($studentId) {
                    $params['student_id'] = $studentId;
                }

                $response = Http::timeout($this->timeout)->get($url, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::warning('Analytics API failed for performance metrics', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return $this->getDefaultPerformanceMetrics();
            } catch (Exception $e) {
                Log::error('Analytics service connection failed for performance metrics', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId
                ]);

                return $this->getDefaultPerformanceMetrics();
            }
        });
    }

    /**
     * Get weakness patterns for students
     */
    public function getWeaknessPatterns(int $tenantId, int $severityMin = null, int $limit = 10): array
    {
        $cacheKey = "analytics:weakness:{$tenantId}:" . ($severityMin ?? 'all') . ":{$limit}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $severityMin, $limit) {
            try {
                $url = "{$this->baseUrl}/api/v1/weakness/patterns/{$tenantId}";
                $params = ['limit' => $limit];
                
                if ($severityMin) {
                    $params['severity_min'] = $severityMin;
                }

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::warning('Analytics API failed for weakness patterns', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return $this->getDefaultWeaknessPatterns();
            } catch (Exception $e) {
                Log::error('Analytics service connection failed for weakness patterns', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId
                ]);

                return $this->getDefaultWeaknessPatterns();
            }
        });
    }

    /**
     * Get quiz recommendations for students
     */
    public function getQuizRecommendations(int $tenantId, int $studentId, int $limit = 10): array
    {
        $cacheKey = "analytics:quiz_recommendations:{$tenantId}:{$studentId}:{$limit}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $studentId, $limit) {
            try {
                $url = "{$this->baseUrl}/api/v1/quiz/recommendations/{$studentId}";
                $params = [
                    'tenant_id' => $tenantId,
                    'limit' => $limit
                ];

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::warning('Analytics API failed for quiz recommendations', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return $this->getDefaultQuizRecommendations();
            } catch (Exception $e) {
                Log::error('Analytics service connection failed for quiz recommendations', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId,
                    'student_id' => $studentId
                ]);

                return $this->getDefaultQuizRecommendations();
            }
        });
    }

    /**
     * Get system health and statistics
     */
    public function getSystemStats(): array
    {
        $cacheKey = "analytics:system_stats";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () {
            try {
                $url = "{$this->baseUrl}/api/v1/health/health";

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url);

                if ($response->successful()) {
                    $health = $response->json();
                    return [
                        'status' => $health['status'] ?? 'unknown',
                        'timestamp' => $health['timestamp'] ?? now()->toISOString(),
                        'version' => $health['version'] ?? 'unknown',
                        'environment' => $health['environment'] ?? 'unknown',
                        'services' => $health['services'] ?? []
                    ];
                }

                return $this->getDefaultSystemStats();
            } catch (Exception $e) {
                Log::error('Analytics service health check failed', [
                    'error' => $e->getMessage()
                ]);

                return $this->getDefaultSystemStats();
            }
        });
    }

    /**
     * Identify weakness patterns for a tenant
     */
    public function identifyWeaknessPatterns(int $tenantId, int $courseId = null, int $minStudents = 5): array
    {
        try {
            $url = "{$this->baseUrl}/api/v1/weakness/identify-patterns";
            $data = [
                'tenant_id' => (string) $tenantId,
                'min_students' => $minStudents
            ];
            
            if ($courseId) {
                $data['course_id'] = (string) $courseId;
            }

            $response = Http::timeout($this->timeout)
                ->withHeaders(['accept-language' => app()->getLocale()])
                ->post($url, $data);

            if ($response->successful()) {
                // Clear related cache after successful pattern identification
                $this->clearWeaknessCache($tenantId);
                return $response->json();
            }

            Log::warning('Analytics API failed for weakness pattern identification', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);

            return [
                'status' => 'error',
                'patterns' => [],
                'total_students_analyzed' => 0,
                'message' => 'Failed to identify weakness patterns'
            ];
        } catch (Exception $e) {
            Log::error('Analytics service connection failed for weakness pattern identification', [
                'error' => $e->getMessage(),
                'tenant_id' => $tenantId
            ]);

            return [
                'status' => 'error',
                'patterns' => [],
                'total_students_analyzed' => 0,
                'message' => 'Service unavailable'
            ];
        }
    }

    /**
     * Generate quiz recommendation for a student
     */
    public function generateQuizRecommendation(
        int $studentId,
        int $courseId,
        int $tenantId,
        int $numQuestions = 5,
        bool $allowStretch = true,
        int $timeLimitMinutes = 20
    ): array {
        try {
            $url = "{$this->baseUrl}/api/v1/quiz/recommend";
            $data = [
                'student_id' => (string) $studentId,
                'course_id' => (string) $courseId,
                'tenant_id' => (string) $tenantId,
                'num_questions' => $numQuestions,
                'allow_stretch' => $allowStretch,
                'time_limit_minutes' => $timeLimitMinutes
            ];

            $response = Http::timeout($this->timeout)
                ->withHeaders(['accept-language' => app()->getLocale()])
                ->post($url, $data);

            if ($response->successful()) {
                // Clear quiz recommendations cache for this student
                $this->clearQuizRecommendationsCache($tenantId, $studentId);
                return $response->json();
            }

            Log::warning('Analytics API failed for quiz recommendation generation', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);

            return [
                'recommendation_id' => null,
                'student_id' => (string) $studentId,
                'course_id' => (string) $courseId,
                'questions' => [],
                'estimated_completion_time_minutes' => 0,
                'focus_areas' => [],
                'recommendation_reasoning' => 'Failed to generate recommendation'
            ];
        } catch (Exception $e) {
            Log::error('Analytics service connection failed for quiz recommendation generation', [
                'error' => $e->getMessage(),
                'student_id' => $studentId,
                'course_id' => $courseId
            ]);

            return [
                'recommendation_id' => null,
                'student_id' => (string) $studentId,
                'course_id' => (string) $courseId,
                'questions' => [],
                'estimated_completion_time_minutes' => 0,
                'focus_areas' => [],
                'recommendation_reasoning' => 'Service unavailable'
            ];
        }
    }

    /**
     * Submit feedback for a quiz recommendation
     */
    public function submitQuizFeedback(string $recommendationId, array $feedbackData): array
    {
        try {
            $url = "{$this->baseUrl}/api/v1/quiz/feedback/{$recommendationId}";

            $response = Http::timeout($this->timeout)
                ->withHeaders(['accept-language' => app()->getLocale()])
                ->post($url, $feedbackData);

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning('Analytics API failed for quiz feedback submission', [
                'status' => $response->status(),
                'response' => $response->body(),
                'recommendation_id' => $recommendationId
            ]);

            return [
                'success' => false,
                'message' => 'Failed to submit feedback'
            ];
        } catch (Exception $e) {
            Log::error('Analytics service connection failed for quiz feedback submission', [
                'error' => $e->getMessage(),
                'recommendation_id' => $recommendationId
            ]);

            return [
                'success' => false,
                'message' => 'Service unavailable'
            ];
        }
    }

    /**
     * Get student-specific weakness data
     */
    public function getStudentWeaknesses(int $tenantId, int $studentId): array
    {
        $cacheKey = "analytics:student_weakness:{$tenantId}:{$studentId}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $studentId) {
            try {
                $url = "{$this->baseUrl}/api/v1/weakness/student/{$tenantId}/{$studentId}";

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::warning('Analytics API failed for student weakness data', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return [
                    'student_id' => $studentId,
                    'weaknesses' => [],
                    'recommendations' => [],
                    'overall_score' => 0
                ];
            } catch (Exception $e) {
                Log::error('Analytics service connection failed for student weakness data', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId,
                    'student_id' => $studentId
                ]);

                return [
                    'student_id' => $studentId,
                    'weaknesses' => [],
                    'recommendations' => [],
                    'overall_score' => 0
                ];
            }
        });
    }

    /**
     * Get quiz recommendation explanation
     */
    public function getQuizRecommendationExplanation(string $recommendationId): array
    {
        $cacheKey = "analytics:quiz_explanation:{$recommendationId}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($recommendationId) {
            try {
                $url = "{$this->baseUrl}/api/v1/quiz/explain/{$recommendationId}";

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::warning('Analytics API failed for quiz recommendation explanation', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return [
                    'explanation' => 'Explanation unavailable',
                    'reasoning' => [],
                    'learning_objectives' => []
                ];
            } catch (Exception $e) {
                Log::error('Analytics service connection failed for quiz recommendation explanation', [
                    'error' => $e->getMessage(),
                    'recommendation_id' => $recommendationId
                ]);

                return [
                    'explanation' => 'Service unavailable',
                    'reasoning' => [],
                    'learning_objectives' => []
                ];
            }
        });
    }

    /**
     * Get quiz statistics for a tenant
     */
    public function getQuizStatistics(
        int $tenantId,
        int $courseId = null,
        string $dateFrom = null,
        string $dateTo = null
    ): array {
        $cacheKey = "analytics:quiz_stats:{$tenantId}:" . md5($courseId . $dateFrom . $dateTo);
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $courseId, $dateFrom, $dateTo) {
            try {
                $url = "{$this->baseUrl}/api/v1/quiz/statistics/{$tenantId}";
                $params = [];
                
                if ($courseId) {
                    $params['course_id'] = $courseId;
                }
                if ($dateFrom) {
                    $params['date_from'] = $dateFrom;
                }
                if ($dateTo) {
                    $params['date_to'] = $dateTo;
                }

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                Log::warning('Analytics API failed for quiz statistics', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return [
                    'total_recommendations' => 0,
                    'total_students' => 0,
                    'average_completion_time' => 0,
                    'effectiveness_score' => 0,
                    'course_breakdown' => []
                ];
            } catch (Exception $e) {
                Log::error('Analytics service connection failed for quiz statistics', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId
                ]);

                return [
                    'total_recommendations' => 0,
                    'total_students' => 0,
                    'average_completion_time' => 0,
                    'effectiveness_score' => 0,
                    'course_breakdown' => []
                ];
            }
        });
    }

    /**
     * Clear analytics cache for tenant
     */
    public function clearCache(int $tenantId): void
    {
        $patterns = [
            "analytics:student_stats:{$tenantId}:*",
            "analytics:course_analytics:{$tenantId}:*",
            "analytics:performance:{$tenantId}:*",
            "analytics:weakness:{$tenantId}:*",
            "analytics:quiz_recommendations:{$tenantId}:*",
            "analytics:student_weakness:{$tenantId}:*",
            "analytics:quiz_stats:{$tenantId}:*"
        ];

        foreach ($patterns as $pattern) {
            $keys = Cache::getRedis()->keys($pattern);
            if (!empty($keys)) {
                Cache::getRedis()->del($keys);
            }
        }
    }

    /**
     * Clear weakness patterns cache for tenant
     */
    public function clearWeaknessCache(int $tenantId): void
    {
        $patterns = [
            "analytics:weakness:{$tenantId}:*",
            "analytics:student_weakness:{$tenantId}:*"
        ];

        foreach ($patterns as $pattern) {
            $keys = Cache::getRedis()->keys($pattern);
            if (!empty($keys)) {
                Cache::getRedis()->del($keys);
            }
        }
    }

    /**
     * Clear quiz recommendations cache for student
     */
    public function clearQuizRecommendationsCache(int $tenantId, int $studentId): void
    {
        $patterns = [
            "analytics:quiz_recommendations:{$tenantId}:{$studentId}:*",
            "analytics:quiz_stats:{$tenantId}:*"
        ];

        foreach ($patterns as $pattern) {
            $keys = Cache::getRedis()->keys($pattern);
            if (!empty($keys)) {
                Cache::getRedis()->del($keys);
            }
        }
    }

    /**
     * Default student stats fallback
     */
    private function getDefaultStudentStats(): array
    {
        return [
            'total_students' => 0,
            'active_students' => 0,
            'average_performance' => 0,
            'completion_rate' => 0,
            'engagement_score' => 0
        ];
    }

    /**
     * Default course analytics fallback
     */
    private function getDefaultCourseAnalytics(): array
    {
        return [
            'total_courses' => 0,
            'active_courses' => 0,
            'completion_rate' => 0,
            'average_rating' => 0,
            'enrollment_trend' => []
        ];
    }

    /**
     * Default performance metrics fallback
     */
    private function getDefaultPerformanceMetrics(): array
    {
        return [
            'overall_performance' => 0,
            'improvement_rate' => 0,
            'subject_scores' => [],
            'trend_data' => [],
            'comparison_data' => []
        ];
    }

    /**
     * Default weakness patterns fallback
     */
    private function getDefaultWeaknessPatterns(): array
    {
        return [
            'status' => 'unavailable',
            'patterns' => [],
            'total_students_analyzed' => 0,
            'message' => 'Service unavailable'
        ];
    }

    /**
     * Default quiz recommendations fallback
     */
    private function getDefaultQuizRecommendations(): array
    {
        return [
            'recommendations' => [],
            'total_count' => 0,
            'message' => 'لم يتم العثور على توصيات' // No recommendations found
        ];
    }

    /**
     * Default system stats fallback
     */
    private function getDefaultSystemStats(): array
    {
        return [
            'status' => 'unavailable',
            'timestamp' => now()->toISOString(),
            'version' => 'unknown',
            'environment' => 'unknown',
            'services' => []
        ];
    }
}
