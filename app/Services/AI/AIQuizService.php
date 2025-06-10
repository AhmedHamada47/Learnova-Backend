<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;

class AIQuizService
{
    private string $baseUrl;
    private int $timeout;
    private int $cacheTimeout;

    public function __construct()
    {
        $this->baseUrl = config('services.ai_student_insights.url', env('AI_STUDENT_INSIGHTS', 'http://localhost:8001'));
        $this->timeout = config('services.ai_student_insights.timeout', env('AI_API_TIMEOUT', 10));
        $this->cacheTimeout = config('services.ai_student_insights.cache_timeout', env('AI_CACHE_TIMEOUT', 300)); // 5 minutes
    }

    /**
     * Get quiz recommendation history for a student with entity names resolved
     * 
     * @param int $studentId Student ID
     * @param int $tenantId Tenant ID
     * @param int $limit Number of recommendations to return
     * @return array Quiz recommendation history with resolved entity names
     */
    public function getRecommendationHistoryWithNames(int $studentId, int $tenantId, int $limit = 10): array
    {
        try {
            // Get raw data from AI service
            $historyData = $this->getRecommendationHistory($studentId, $tenantId, $limit);
            
            if (empty($historyData) || empty($historyData['recommendations'])) {
                return $historyData;
            }
            
            // Extract course IDs and course idea IDs from recommendations
            $courseIds = [];
            $courseIdeaIds = [];
            
            foreach ($historyData['recommendations'] as $recommendation) {
                // Course IDs
                if (isset($recommendation['course_id']) && is_numeric($recommendation['course_id'])) {
                    $courseIds[] = $recommendation['course_id'];
                }
                
                // Focus areas (course idea IDs)
                if (isset($recommendation['focus_areas']) && is_array($recommendation['focus_areas'])) {
                    foreach ($recommendation['focus_areas'] as $focusArea) {
                        if (is_numeric($focusArea)) {
                            $courseIdeaIds[] = $focusArea;
                        }
                    }
                }
                
                // Check questions for course ideas
                if (isset($recommendation['questions']) && is_array($recommendation['questions'])) {
                    foreach ($recommendation['questions'] as $question) {
                        if (isset($question['course_idea_id']) && is_numeric($question['course_idea_id'])) {
                            $courseIdeaIds[] = $question['course_idea_id'];
                        }
                    }
                }
            }
            
            // Remove duplicates
            $courseIds = array_unique($courseIds);
            $courseIdeaIds = array_unique($courseIdeaIds);
            
            // Bulk resolve entity IDs to names
            $courseNames = [];
            $courseIdeaNames = [];
            
            if (!empty($courseIds)) {
                $courseNames = Course::whereIn('id', $courseIds)
                    ->pluck('name', 'id')
                    ->toArray();
            }
            
            if (!empty($courseIdeaIds)) {
                $courseIdeaNames = CourseIdea::whereIn('id', $courseIdeaIds)
                    ->pluck('name', 'id')
                    ->toArray();
            }
            
            // Replace IDs with names in response
            foreach ($historyData['recommendations'] as &$recommendation) {
                // Replace course_id with course_name
                if (isset($recommendation['course_id']) && isset($courseNames[$recommendation['course_id']])) {
                    $recommendation['course_name'] = $courseNames[$recommendation['course_id']];
                }
                
                // Replace focus_areas IDs with names
                if (isset($recommendation['focus_areas']) && is_array($recommendation['focus_areas'])) {
                    $recommendation['focus_area_names'] = [];
                    foreach ($recommendation['focus_areas'] as $focusAreaId) {
                        if (is_numeric($focusAreaId) && isset($courseIdeaNames[$focusAreaId])) {
                            $recommendation['focus_area_names'][] = $courseIdeaNames[$focusAreaId];
                        } else {
                            // If it's already a name, keep it
                            $recommendation['focus_area_names'][] = $focusAreaId;
                        }
                    }
                }
                
                // Replace course idea IDs in questions
                if (isset($recommendation['questions']) && is_array($recommendation['questions'])) {
                    foreach ($recommendation['questions'] as &$question) {
                        if (isset($question['course_idea_id']) && isset($courseIdeaNames[$question['course_idea_id']])) {
                            $question['course_idea_name'] = $courseIdeaNames[$question['course_idea_id']];
                        }
                    }
                }
            }
            
            Log::info('Quiz recommendation history retrieved with entity resolution', [
                'tenant_id' => $tenantId,
                'student_id' => $studentId,
                'recommendations_count' => count($historyData['recommendations']),
                'resolved_courses' => count($courseNames),
                'resolved_course_ideas' => count($courseIdeaNames)
            ]);
            
            return $historyData;
            
        } catch (Exception $e) {
            Log::error('Error retrieving quiz recommendation history with names', [
                'error' => $e->getMessage(),
                'tenant_id' => $tenantId,
                'student_id' => $studentId
            ]);
            
            // Fallback to original method
            return $this->getRecommendationHistory($studentId, $tenantId, $limit);
        }
    }

    /**
     * Get explanation for a quiz recommendation with entity names resolved
     * 
     * @param string $recommendationId Recommendation ID
     * @return array Quiz recommendation explanation with resolved entity names
     */
    public function getRecommendationExplanationWithNames(string $recommendationId): array
    {
        try {
            // Get raw explanation from AI service
            $explanationData = $this->getRecommendationExplanation($recommendationId);
            
            if (empty($explanationData)) {
                return $explanationData;
            }
            
            // Transform the AI service response to a more user-friendly format
            $transformedData = $this->transformExplanationResponse($explanationData);
            
            // Extract course idea IDs from explanation content (if any)
            $courseIdeaIds = $this->extractCourseIdeaIds($transformedData);
            
            // Bulk resolve course idea IDs to names
            $courseIdeaNames = [];
            if (!empty($courseIdeaIds)) {
                $courseIdeaNames = CourseIdea::whereIn('id', $courseIdeaIds)
                    ->pluck('name', 'id')
                    ->toArray();
            }
            
            // Replace IDs with names in explanation content
            $this->replaceIdsWithNames($transformedData, $courseIdeaNames);
            
            Log::info('Quiz recommendation explanation retrieved with entity resolution', [
                'recommendation_id' => $recommendationId,
                'resolved_course_ideas' => count($courseIdeaNames)
            ]);
            
            return $transformedData;
            
        } catch (Exception $e) {
            Log::error('Error retrieving quiz recommendation explanation with names', [
                'error' => $e->getMessage(),
                'recommendation_id' => $recommendationId
            ]);
            
            // Fallback to original method
            return $this->getRecommendationExplanation($recommendationId);
        }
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
     * Generate personalized quiz recommendation
     * 
     * @param int $courseId Course ID
     * @param int $studentId Student ID
     * @param int $tenantId Tenant ID
     * @param array $options Additional options (num_questions, time_limit_minutes, allow_stretch)
     * @return array AI service response with quiz recommendation
     */
    public function generatePersonalizedQuiz(
        int $courseId,
        int $studentId,
        int $tenantId,
        array $options = []
    ): array {
        try {
            $url = "{$this->baseUrl}/api/v1/quiz/recommend";
            
            // Prepare request body with defaults
            $requestBody = [
                'course_id' => (string)$courseId,
                'student_id' => (string)$studentId,
                'tenant_id' => (string)$tenantId,
                'num_questions' => $options['num_questions'] ?? 5,
                'time_limit_minutes' => $options['time_limit_minutes'] ?? 20,
                'allow_stretch' => $options['allow_stretch'] ?? true,
            ];
            
            Log::info('Generating personalized quiz recommendation', [
                'request_body' => $requestBody,
                'ai_service_url' => $url
            ]);
            
            $response = Http::timeout($this->timeout)
                ->withHeaders(['accept-language' => app()->getLocale()])
                ->post($url, $requestBody);
                
            if ($response->successful()) {
                $responseData = $response->json();
                
                Log::info('AI quiz recommendation generated successfully', [
                    'recommendation_id' => $responseData['recommendation_id'] ?? 'unknown',
                    'questions_count' => count($responseData['questions'] ?? []),
                    'estimated_time' => $responseData['estimated_completion_time_minutes'] ?? 0
                ]);
                
                return $responseData;
            }
            
            Log::error('AI service returned unsuccessful response for quiz recommendation', [
                'status_code' => $response->status(),
                'response_body' => $response->body()
            ]);
            
            return $this->getDefaultQuizRecommendationResponse();
            
        } catch (Exception $e) {
            Log::error('AI service connection failed for quiz recommendation generation', [
                'error' => $e->getMessage(),
                'course_id' => $courseId,
                'student_id' => $studentId,
                'tenant_id' => $tenantId
            ]);
            
            return $this->getDefaultQuizRecommendationResponse();
        }
    }

    /**
     * Clear student recommendation cache
     */
    public function clearStudentRecommendationCache(int $tenantId, int $studentId): void
    {
        $patterns = [
            "ai_quiz:history:{$tenantId}:{$studentId}:*",
            "ai_quiz:stats:{$tenantId}:*",
            "ai_quiz:tenant_recommendations:{$tenantId}:*"
        ];

        foreach ($patterns as $pattern) {
            $keys = Cache::getRedis()->keys($pattern);
            if (!empty($keys)) {
                Cache::getRedis()->del($keys);
            }
        }
    }

    /**
     * Default responses
     */
    private function getDefaultHistoryResponse(): array
    {
        return [
            'recommendations' => [],
            'total_count' => 0,
            'message' => 'لم يتم العثور على توصيات' // No recommendations found
        ];
    }
    
    private function getDefaultQuizRecommendationResponse(): array
    {
        return [
            'recommendation_id' => 'error-' . uniqid(),
            'student_id' => null,
            'course_id' => null,
            'questions' => [],
            'estimated_completion_time_minutes' => 0,
            'focus_areas' => [],
            'recommendation_reasoning' => 'Unable to generate quiz recommendation at this time. Please try again later.',
            'created_at' => now()->toISOString(),
            'error' => true
        ];
    }

    private function getDefaultExplanationResponse(): array
    {
        return [
            'explanation' => 'لا يتوفر شرح في الوقت الحالي', // No explanation available
            'reasoning' => [],
            'learning_objectives' => [],
            'personalization_factors' => [],
            'difficulty_rationale' => '',
            'topic_selection_logic' => []
        ];
    }

    private function getDefaultStatisticsResponse(): array
    {
        return [
            'total_recommendations' => 0,
            'total_students' => 0,
            'average_completion_time' => 0,
            'effectiveness_score' => 0,
            'pending_recommendations' => 0,
            'completed_recommendations' => 0,
            'course_breakdown' => [],
            'difficulty_distribution' => [
                'easy' => 0,
                'medium' => 0,
                'hard' => 0
            ],
            'purpose_distribution' => [
                'practice' => 0,
                'assessment' => 0,
                'review' => 0,
                'challenge' => 0
            ]
        ];
    }

    /**
     * Transform AI service explanation response to user-friendly format
     */
    private function transformExplanationResponse(array $aiResponse): array
    {
        // Handle the actual AI service response structure
        if (isset($aiResponse['explanation_sections'])) {
            $sections = $aiResponse['explanation_sections'];
            
            return [
                'recommendation_id' => $aiResponse['recommendation_id'] ?? null,
                'explanation' => $this->buildExplanationText($sections),
                'personalization_factors' => $sections['quiz.personalization_factors'] ?? [],
                'difficulty_rationale' => $this->buildDifficultyRationale($sections),
                'topic_selection_logic' => $sections['quiz.selection_strategy'] ?? [],
                'confidence_level' => 'medium', // Default since AI service doesn't provide this
                'learning_objectives' => $sections['quiz.learning_outcomes'] ?? [],
                'expected_outcomes' => $sections['quiz.learning_outcomes'] ?? [],
                'time_management' => $sections['quiz.time_management'] ?? []
            ];
        }
        
        // Fallback for unexpected response format
        return $aiResponse;
    }
    
    /**
     * Build explanation text from AI service sections
     */
    private function buildExplanationText(array $sections): string
    {
        $explanationParts = [];
        
        if (!empty($sections['quiz.selection_strategy'])) {
            $explanationParts[] = implode('. ', $sections['quiz.selection_strategy']);
        }
        
        if (!empty($sections['quiz.difficulty_rationale'])) {
            $explanationParts[] = implode('. ', $sections['quiz.difficulty_rationale']);
        }
        
        if (!empty($sections['quiz.personalization_factors'])) {
            $explanationParts[] = implode('. ', $sections['quiz.personalization_factors']);
        }
        
        return implode('. ', $explanationParts);
    }
    
    /**
     * Build difficulty rationale from AI service sections
     */
    private function buildDifficultyRationale(array $sections): string
    {
        if (!empty($sections['quiz.difficulty_rationale'])) {
            return implode('. ', $sections['quiz.difficulty_rationale']);
        }
        
        return '';
    }
    
    /**
     * Extract course idea IDs from explanation content
     */
    private function extractCourseIdeaIds(array $data): array
    {
        $courseIdeaIds = [];
        
        // Look for numeric IDs in explanation text and arrays
        $fieldsToCheck = [
            'explanation',
            'personalization_factors',
            'topic_selection_logic',
            'learning_objectives',
            'expected_outcomes'
        ];
        
        foreach ($fieldsToCheck as $field) {
            if (isset($data[$field])) {
                if (is_array($data[$field])) {
                    foreach ($data[$field] as $item) {
                        if (is_numeric($item)) {
                            $courseIdeaIds[] = $item;
                        }
                    }
                } elseif (is_string($data[$field])) {
                    // Extract numeric IDs from text using regex
                    preg_match_all('/\b\d+\b/', $data[$field], $matches);
                    foreach ($matches[0] as $match) {
                        if (strlen($match) <= 5) { // Reasonable ID length
                            $courseIdeaIds[] = $match;
                        }
                    }
                }
            }
        }
        
        return array_unique($courseIdeaIds);
    }
    
    /**
     * Replace IDs with names in explanation data
     */
    private function replaceIdsWithNames(array &$data, array $courseIdeaNames): void
    {
        foreach ($data as $key => &$value) {
            if (is_array($value)) {
                foreach ($value as &$item) {
                    if (is_numeric($item) && isset($courseIdeaNames[$item])) {
                        $item = $courseIdeaNames[$item];
                    }
                }
            } elseif (is_string($value)) {
                // Replace numeric IDs in text with names
                foreach ($courseIdeaNames as $id => $name) {
                    $value = str_replace((string)$id, $name, $value);
                }
            }
        }
    }
}