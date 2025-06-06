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
    public function getWeaknessPatterns(int $tenantId, int $studentId = null): array
    {
        $cacheKey = "analytics:weakness:{$tenantId}:" . ($studentId ?? 'all');
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $studentId) {
            try {
                $url = "{$this->baseUrl}/api/v1/weakness/patterns/{$tenantId}";
                $params = [];
                
                if ($studentId) {
                    $params['student_id'] = $studentId;
                }

                $response = Http::timeout($this->timeout)->get($url, $params);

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
    public function getQuizRecommendations(int $tenantId, int $studentId): array
    {
        $cacheKey = "analytics:quiz_recommendations:{$tenantId}:{$studentId}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $studentId) {
            try {
                $url = "{$this->baseUrl}/api/v1/quiz/recommendations/{$studentId}";

                $response = Http::timeout($this->timeout)->get($url);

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
                $url = "{$this->baseUrl}/health";

                $response = Http::timeout($this->timeout)->get($url);

                if ($response->successful()) {
                    $health = $response->json();
                    return [
                        'status' => $health['status'] ?? 'unknown',
                        'uptime' => $health['uptime'] ?? 0,
                        'version' => $health['version'] ?? 'unknown',
                        'connected_services' => $health['services'] ?? []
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
     * Clear analytics cache for tenant
     */
    public function clearCache(int $tenantId): void
    {
        $patterns = [
            "analytics:student_stats:{$tenantId}:*",
            "analytics:course_analytics:{$tenantId}:*",
            "analytics:performance:{$tenantId}:*",
            "analytics:weakness:{$tenantId}:*",
            "analytics:quiz_recommendations:{$tenantId}:*"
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
            'identified_patterns' => 0,
            'common_weaknesses' => [],
            'improvement_suggestions' => [],
            'severity_distribution' => []
        ];
    }

    /**
     * Default quiz recommendations fallback
     */
    private function getDefaultQuizRecommendations(): array
    {
        return [
            'recommended_quizzes' => [],
            'difficulty_level' => 'medium',
            'estimated_time' => 0,
            'success_probability' => 0
        ];
    }

    /**
     * Default system stats fallback
     */
    private function getDefaultSystemStats(): array
    {
        return [
            'status' => 'unavailable',
            'uptime' => 0,
            'version' => 'unknown',
            'connected_services' => []
        ];
    }
}
