<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;

class AIWeaknessService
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
     * Get student-specific weakness analysis with entity names resolved
     * 
     * @param int $tenantId Tenant ID
     * @param int $studentId Student ID
     * @return array Student weakness analysis data with resolved entity names
     */
    public function getStudentWeaknessesWithNames(int $tenantId, int $studentId): array
    {
        try {
            // Get raw data from AI service
            $weaknessData = $this->getStudentWeaknesses($tenantId, $studentId);
            
            if (empty($weaknessData) || empty($weaknessData['weaknesses'])) {
                return $weaknessData;
            }
            
            // Extract course idea IDs from weaknesses
            $courseIdeaIds = [];
            foreach ($weaknessData['weaknesses'] as $weakness) {
                if (isset($weakness['course_idea_id']) && is_numeric($weakness['course_idea_id'])) {
                    $courseIdeaIds[] = $weakness['course_idea_id'];
                }
                // Also check for array of course ideas
                if (isset($weakness['course_ideas']) && is_array($weakness['course_ideas'])) {
                    foreach ($weakness['course_ideas'] as $ideaId) {
                        if (is_numeric($ideaId)) {
                            $courseIdeaIds[] = $ideaId;
                        }
                    }
                }
            }
            
            // Remove duplicates
            $courseIdeaIds = array_unique($courseIdeaIds);
            
            // Bulk resolve course idea IDs to names
            $courseIdeaNames = [];
            if (!empty($courseIdeaIds)) {
                $courseIdeaNames = CourseIdea::whereIn('id', $courseIdeaIds)
                    ->pluck('name', 'id')
                    ->toArray();
            }
            
            // Replace IDs with names in response
            foreach ($weaknessData['weaknesses'] as &$weakness) {
                // Replace single course_idea_id
                if (isset($weakness['course_idea_id']) && isset($courseIdeaNames[$weakness['course_idea_id']])) {
                    $weakness['course_idea_name'] = $courseIdeaNames[$weakness['course_idea_id']];
                }
                
                // Replace array of course_ideas
                if (isset($weakness['course_ideas']) && is_array($weakness['course_ideas'])) {
                    $weakness['course_idea_names'] = [];
                    foreach ($weakness['course_ideas'] as $ideaId) {
                        if (isset($courseIdeaNames[$ideaId])) {
                            $weakness['course_idea_names'][] = $courseIdeaNames[$ideaId];
                        }
                    }
                }
                
                // Replace area if it's an ID
                if (isset($weakness['area']) && is_numeric($weakness['area']) && isset($courseIdeaNames[$weakness['area']])) {
                    $weakness['area'] = $courseIdeaNames[$weakness['area']];
                }
            }
            
            Log::info('Student weakness data retrieved with entity resolution', [
                'tenant_id' => $tenantId,
                'student_id' => $studentId,
                'weaknesses_count' => count($weaknessData['weaknesses']),
                'resolved_entities' => count($courseIdeaNames)
            ]);
            
            return $weaknessData;
            
        } catch (Exception $e) {
            Log::error('Error retrieving student weakness data with names', [
                'error' => $e->getMessage(),
                'tenant_id' => $tenantId,
                'student_id' => $studentId
            ]);
            
            // Fallback to original method
            return $this->getStudentWeaknesses($tenantId, $studentId);
        }
    }

    /**
     * Get student-specific weakness analysis
     * 
     * @param int $tenantId Tenant ID
     * @param int $studentId Student ID
     * @return array Student weakness analysis data
     */
    public function getStudentWeaknesses(int $tenantId, int $studentId): array
    {
        $cacheKey = "ai_weakness:student:{$tenantId}:{$studentId}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $studentId) {
            try {
                $url = "{$this->baseUrl}/api/v1/weakness/student/{$tenantId}/{$studentId}";

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url);

                if ($response->successful()) {
                    $result = $response->json();
                    
                    Log::debug('Student weakness data retrieved successfully', [
                        'tenant_id' => $tenantId,
                        'student_id' => $studentId,
                        'weaknesses_count' => count($result['weaknesses'] ?? [])
                    ]);
                    
                    return $result;
                }

                Log::warning('AI API failed for student weakness data', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'tenant_id' => $tenantId,
                    'student_id' => $studentId
                ]);

                return $this->getDefaultStudentWeaknessResponse($studentId);
                
            } catch (Exception $e) {
                Log::error('AI service connection failed for student weakness data', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId,
                    'student_id' => $studentId
                ]);

                return $this->getDefaultStudentWeaknessResponse($studentId);
            }
        });
    }

    /**
     * Identify weakness patterns for a tenant
     * 
     * @param int $tenantId Tenant ID
     * @param int|null $courseId Optional course ID to filter by
     * @param int $minStudents Minimum students required for pattern identification
     * @return array Response containing identified patterns
     */
    public function identifyPatterns(int $tenantId, int $courseId = null, int $minStudents = 5): array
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
                $this->clearPatternCache($tenantId);
                
                $result = $response->json();
                
                Log::info('Weakness patterns identified successfully', [
                    'tenant_id' => $tenantId,
                    'course_id' => $courseId,
                    'patterns_found' => count($result['patterns'] ?? []),
                    'students_analyzed' => $result['total_students_analyzed'] ?? 0
                ]);
                
                return $result;
            }

            Log::warning('AI API failed for weakness pattern identification', [
                'status' => $response->status(),
                'response' => $response->body(),
                'tenant_id' => $tenantId,
                'course_id' => $courseId
            ]);

            return $this->getDefaultIdentificationResponse($tenantId, 'Failed to identify weakness patterns');
            
        } catch (Exception $e) {
            Log::error('AI service connection failed for weakness pattern identification', [
                'error' => $e->getMessage(),
                'tenant_id' => $tenantId,
                'course_id' => $courseId
            ]);

            return $this->getDefaultIdentificationResponse($tenantId, 'Service unavailable');
        }
    }

    /**
     * Get existing weakness patterns for a tenant
     * 
     * @param int $tenantId Tenant ID
     * @param int|null $severityMin Minimum severity level filter
     * @param int $limit Maximum number of patterns to return
     * @return array Array of weakness patterns
     */
    public function getPatterns(int $tenantId, int $severityMin = null, int $limit = 10): array
    {
        $cacheKey = "ai_weakness:patterns:{$tenantId}:" . ($severityMin ?? 'all') . ":{$limit}";
        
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
                    $result = $response->json();
                    
                    Log::debug('Weakness patterns retrieved successfully', [
                        'tenant_id' => $tenantId,
                        'patterns_count' => count($result),
                        'severity_filter' => $severityMin
                    ]);
                    
                    return $result;
                }

                Log::warning('AI API failed for weakness patterns retrieval', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'tenant_id' => $tenantId
                ]);

                return [];
                
            } catch (Exception $e) {
                Log::error('AI service connection failed for weakness patterns retrieval', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId
                ]);

                return [];
            }
        });
    }

    /**
     * Get weakness patterns by severity level
     * 
     * @param int $tenantId Tenant ID
     * @param int $severity Severity level (1-10)
     * @return array Patterns filtered by severity
     */
    public function getPatternsBySeverity(int $tenantId, int $severity): array
    {
        return $this->getPatterns($tenantId, $severity);
    }

    /**
     * Get critical weakness patterns (severity >= 7)
     * 
     * @param int $tenantId Tenant ID
     * @return array Critical weakness patterns
     */
    public function getCriticalPatterns(int $tenantId): array
    {
        return $this->getPatterns($tenantId, 7, 20);
    }

    /**
     * Get weakness patterns for a specific course
     * 
     * @param int $tenantId Tenant ID
     * @param int $courseId Course ID
     * @return array Course-specific weakness patterns
     */
    public function getCourseWeaknessPatterns(int $tenantId, int $courseId): array
    {
        $cacheKey = "ai_weakness:course_patterns:{$tenantId}:{$courseId}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $courseId) {
            // Get all patterns and filter by course-related weaknesses
            $allPatterns = $this->getPatterns($tenantId, null, 50);
            
            // Filter patterns that contain course-related weaknesses
            $coursePatterns = array_filter($allPatterns, function ($pattern) use ($courseId) {
                // This would need to be enhanced based on actual API response structure
                // For now, return all patterns as we don't have course filtering in the API
                return true;
            });
            
            return array_values($coursePatterns);
        });
    }

    /**
     * Get weakness statistics for tenant
     * 
     * @param int $tenantId Tenant ID
     * @return array Weakness statistics summary
     */
    public function getWeaknessStatistics(int $tenantId): array
    {
        $cacheKey = "ai_weakness:stats:{$tenantId}";
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId) {
            $patterns = $this->getPatterns($tenantId, null, 100);
            
            $stats = [
                'total_patterns' => count($patterns),
                'critical_patterns' => 0,
                'moderate_patterns' => 0,
                'low_patterns' => 0,
                'total_students_affected' => 0,
                'most_common_weaknesses' => [],
                'severity_distribution' => [
                    'critical' => 0,
                    'moderate' => 0,
                    'low' => 0
                ]
            ];
            
            foreach ($patterns as $pattern) {
                $severity = $pattern['severity'] ?? 1;
                $studentCount = $pattern['student_count'] ?? 0;
                
                $stats['total_students_affected'] += $studentCount;
                
                if ($severity >= 7) {
                    $stats['critical_patterns']++;
                    $stats['severity_distribution']['critical']++;
                } elseif ($severity >= 4) {
                    $stats['moderate_patterns']++;
                    $stats['severity_distribution']['moderate']++;
                } else {
                    $stats['low_patterns']++;
                    $stats['severity_distribution']['low']++;
                }
                
                // Collect common weaknesses
                $weakCourseIdeas = $pattern['weak_course_ideas'] ?? [];
                foreach ($weakCourseIdeas as $weakness) {
                    if (!in_array($weakness, $stats['most_common_weaknesses'])) {
                        $stats['most_common_weaknesses'][] = $weakness;
                    }
                }
            }
            
            // Limit most common weaknesses to top 10
            $stats['most_common_weaknesses'] = array_slice($stats['most_common_weaknesses'], 0, 10);
            
            return $stats;
        });
    }

    /**
     * Clear weakness patterns cache for tenant
     * 
     * @param int $tenantId Tenant ID
     * @return void
     */
    public function clearPatternCache(int $tenantId): void
    {
        $patterns = [
            "ai_weakness:patterns:{$tenantId}:*",
            "ai_weakness:student:{$tenantId}:*",
            "ai_weakness:course_patterns:{$tenantId}:*",
            "ai_weakness:stats:{$tenantId}"
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($pattern, '*')) {
                $keys = Cache::getRedis()->keys($pattern);
                if (!empty($keys)) {
                    Cache::getRedis()->del($keys);
                }
            } else {
                Cache::forget($pattern);
            }
        }
        
        Log::info('Weakness patterns cache cleared', ['tenant_id' => $tenantId]);
    }

    /**
     * Clear specific student weakness cache
     * 
     * @param int $tenantId Tenant ID
     * @param int $studentId Student ID
     * @return void
     */
    public function clearStudentWeaknessCache(int $tenantId, int $studentId): void
    {
        $cacheKey = "ai_weakness:student:{$tenantId}:{$studentId}";
        Cache::forget($cacheKey);
        
        Log::debug('Student weakness cache cleared', [
            'tenant_id' => $tenantId,
            'student_id' => $studentId
        ]);
    }

    /**
     * Get default identification response
     * 
     * @param int $tenantId Tenant ID
     * @param string $message Error message
     * @return array Default response structure
     */
    private function getDefaultIdentificationResponse(int $tenantId, string $message): array
    {
        return [
            'status' => 'error',
            'patterns' => [],
            'total_students_analyzed' => 0,
            'message' => $message,
            'tenant_id' => $tenantId
        ];
    }

    /**
     * Get default student weakness response
     * 
     * @param int $studentId Student ID
     * @return array Default student weakness structure
     */
    private function getDefaultStudentWeaknessResponse(int $studentId): array
    {
        return [
            'student_id' => $studentId,
            'weaknesses' => [],
            'recommendations' => [],
            'overall_score' => 0,
            'last_analysis' => null,
            'improvement_areas' => []
        ];
    }
}