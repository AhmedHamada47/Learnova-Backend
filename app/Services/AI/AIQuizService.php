<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;

class AIQuizService
{
    private string $baseUrl;
    private int $timeout;
    private int $cacheTimeout;

    public function __construct()
    {
        $this->baseUrl = config('services.ai_student_insights.url', 'http://localhost:8001');
        $this->timeout = config('services.ai_student_insights.timeout', 10);
        $this->cacheTimeout = config('services.ai_student_insights.cache_timeout', 300); // 5 minutes
    }

    /**
     * Generate quiz recommendation for a student
     */
    public function generateRecommendation(
        int $studentId,
        int $courseId,
        int $tenantId,
        int $numQuestions = 5,
        bool $allowStretch = true,
        int $timeLimitMinutes = 20
    ): array {
        try {
            $this->validateRecommendationParameters($studentId, $courseId, $tenantId, $numQuestions, $timeLimitMinutes);
            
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
                $result = $response->json();
                $this->clearStudentRecommendationCache($tenantId, $studentId);
                
                Log::info('Quiz recommendation generated successfully', [
                    'student_id' => $studentId,
                    'course_id' => $courseId,
                    'recommendation_id' => $result['recommendation_id'] ?? null
                ]);
                
                return $result;
            }

            return $this->getDefaultRecommendationResponse($studentId, $courseId, 'Failed to generate recommendation');
            
        } catch (Exception $e) {
            Log::error('AI service connection failed for quiz recommendation generation', [
                'error' => $e->getMessage(),
                'student_id' => $studentId
            ]);

            return $this->getDefaultRecommendationResponse($studentId, $courseId, 'Service unavailable');
        }
    }

    /**
     * Get all quiz recommendations for a tenant
     */
    public function getAllRecommendations(int $tenantId, int $limit = 50, int $offset = 0): array
    {
        $cacheKey = "ai_quiz:all_recommendations:{$tenantId}:{$limit}:{$offset}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $limit, $offset) {
            try {
                $url = "{$this->baseUrl}/api/v1/quiz/recommendations/tenant/{$tenantId}";
                $params = ['limit' => $limit, 'offset' => $offset];

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                return $this->getDefaultAllRecommendationsResponse();
                
            } catch (Exception $e) {
                Log::error('AI service connection failed for all quiz recommendations', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId
                ]);

                return $this->getDefaultAllRecommendationsResponse();
            }
        });
    }

    /**
     * Get quiz recommendation history for a student
     */
    public function getRecommendationHistory(int $studentId, int $tenantId, int $limit = 10): array
    {
        $cacheKey = "ai_quiz:history:{$tenantId}:{$studentId}:{$limit}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($studentId, $tenantId, $limit) {
            try {
                $url = "{$this->baseUrl}/api/v1/quiz/recommendations/{$studentId}";
                $params = ['tenant_id' => $tenantId, 'limit' => $limit];

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                return $this->getDefaultHistoryResponse();
                
            } catch (Exception $e) {
                Log::error('AI service connection failed for quiz recommendation history', [
                    'error' => $e->getMessage(),
                    'student_id' => $studentId
                ]);

                return $this->getDefaultHistoryResponse();
            }
        });
    }

    /**
     * Get explanation for a quiz recommendation
     */
    public function getRecommendationExplanation(string $recommendationId): array
    {
        $cacheKey = "ai_quiz:explanation:{$recommendationId}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($recommendationId) {
            try {
                $url = "{$this->baseUrl}/api/v1/quiz/explain/{$recommendationId}";

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url);

                if ($response->successful()) {
                    return $response->json();
                }

                return $this->getDefaultExplanationResponse();
                
            } catch (Exception $e) {
                Log::error('AI service connection failed for quiz recommendation explanation', [
                    'error' => $e->getMessage(),
                    'recommendation_id' => $recommendationId
                ]);

                return $this->getDefaultExplanationResponse();
            }
        });
    }

    /**
     * Submit feedback for a quiz recommendation
     */
    public function submitFeedback(string $recommendationId, array $feedbackData): array
    {
        try {
            $this->validateFeedbackData($feedbackData);
            
            $url = "{$this->baseUrl}/api/v1/quiz/feedback/{$recommendationId}";

            $response = Http::timeout($this->timeout)
                ->withHeaders(['accept-language' => app()->getLocale()])
                ->post($url, $feedbackData);

            if ($response->successful()) {
                Log::info('Quiz feedback submitted successfully', [
                    'recommendation_id' => $recommendationId
                ]);
                
                return $response->json();
            }

            return ['success' => false, 'message' => 'Failed to submit feedback'];
            
        } catch (Exception $e) {
            Log::error('AI service connection failed for quiz feedback submission', [
                'error' => $e->getMessage(),
                'recommendation_id' => $recommendationId
            ]);

            return ['success' => false, 'message' => 'Service unavailable'];
        }
    }

    /**
     * Get quiz statistics for a tenant
     */
    public function getStatistics(
        int $tenantId,
        int $courseId = null,
        string $dateFrom = null,
        string $dateTo = null
    ): array {
        $cacheKey = "ai_quiz:stats:{$tenantId}:" . md5($courseId . $dateFrom . $dateTo);
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $courseId, $dateFrom, $dateTo) {
            try {
                $url = "{$this->baseUrl}/api/v1/quiz/statistics/{$tenantId}";
                $params = [];
                
                if ($courseId) $params['course_id'] = $courseId;
                if ($dateFrom) $params['date_from'] = $dateFrom;
                if ($dateTo) $params['date_to'] = $dateTo;

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                return $this->getDefaultStatisticsResponse();
                
            } catch (Exception $e) {
                Log::error('AI service connection failed for quiz statistics', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId
                ]);

                return $this->getDefaultStatisticsResponse();
            }
        });
    }

    /**
     * Clear student recommendation cache
     */
    public function clearStudentRecommendationCache(int $tenantId, int $studentId): void
    {
        $patterns = [
            "ai_quiz:history:{$tenantId}:{$studentId}:*",
            "ai_quiz:stats:{$tenantId}:*"
        ];

        foreach ($patterns as $pattern) {
            $keys = Cache::getRedis()->keys($pattern);
            if (!empty($keys)) {
                Cache::getRedis()->del($keys);
            }
        }
    }

    /**
     * Validate recommendation parameters
     */
    private function validateRecommendationParameters(
        int $studentId,
        int $courseId,
        int $tenantId,
        int $numQuestions,
        int $timeLimitMinutes
    ): void {
        if ($studentId <= 0) throw new \InvalidArgumentException('Student ID must be positive');
        if ($courseId <= 0) throw new \InvalidArgumentException('Course ID must be positive');
        if ($tenantId <= 0) throw new \InvalidArgumentException('Tenant ID must be positive');
        if ($numQuestions < 1 || $numQuestions > 20) throw new \InvalidArgumentException('Number of questions must be between 1 and 20');
        if ($timeLimitMinutes < 5 || $timeLimitMinutes > 120) throw new \InvalidArgumentException('Time limit must be between 5 and 120 minutes');
    }

    /**
     * Validate feedback data
     */
    private function validateFeedbackData(array $feedbackData): void
    {
        if (!isset($feedbackData['rating'])) {
            throw new \InvalidArgumentException('Missing required field: rating');
        }
        
        $rating = $feedbackData['rating'];
        if (!is_numeric($rating) || $rating < 1 || $rating > 5) {
            throw new \InvalidArgumentException('Rating must be between 1 and 5');
        }
    }

    /**
     * Default responses
     */
    private function getDefaultRecommendationResponse(int $studentId, int $courseId, string $message): array
    {
        return [
            'recommendation_id' => null,
            'student_id' => (string) $studentId,
            'course_id' => (string) $courseId,
            'questions' => [],
            'estimated_completion_time_minutes' => 0,
            'focus_areas' => [],
            'recommendation_reasoning' => $message,
            'created_at' => now()->toISOString()
        ];
    }

    private function getDefaultAllRecommendationsResponse(): array
    {
        return [
            'recommendations' => [],
            'total_count' => 0,
            'has_more' => false,
            'message' => 'لم يتم العثور على توصيات' // No recommendations found
        ];
    }

    private function getDefaultHistoryResponse(): array
    {
        return [
            'recommendations' => [],
            'total_count' => 0,
            'message' => 'لم يتم العثور على توصيات' // No recommendations found
        ];
    }

    private function getDefaultExplanationResponse(): array
    {
        return [
            'explanation' => 'لا يتوفر شرح في الوقت الحالي', // No explanation available
            'reasoning' => [],
            'learning_objectives' => []
        ];
    }

    private function getDefaultStatisticsResponse(): array
    {
        return [
            'total_recommendations' => 0,
            'total_students' => 0,
            'average_completion_time' => 0,
            'effectiveness_score' => 0,
            'course_breakdown' => []
        ];
    }
}
