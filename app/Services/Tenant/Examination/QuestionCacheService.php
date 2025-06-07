<?php

namespace App\Services\Tenant\Examination;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class QuestionCacheService
{
    private const CACHE_PREFIX = 'exam_questions';
    private const DEFAULT_TTL = 3600; // 1 hour
    private const CACHE_VERSION = 'v1'; // For cache invalidation when structure changes

    /**
     * Generate cache key for exam questions.
     *
     * @param int $examId
     * @param int $userId
     * @param string $status
     * @return string
     */
    private function getCacheKey(int $examId, int $userId, string $status): string
    {
        $tenantId = tenant('id') ?? 'default';
        return implode(':', [
            self::CACHE_PREFIX,
            self::CACHE_VERSION,
            $tenantId,
            $examId,
            $userId,
            $status
        ]);
    }

    /**
     * Get cached questions for an exam.
     *
     * @param int $examId
     * @param int $userId
     * @param string $status
     * @return array|null
     */
    public function getCachedQuestions(int $examId, int $userId, string $status): ?array
    {
        try {
            $key = $this->getCacheKey($examId, $userId, $status);
            $cached = Redis::get($key);
            
            if ($cached) {
                $data = json_decode($cached, true);
                
                Log::info('Cache hit for exam questions', [
                    'exam_id' => $examId,
                    'user_id' => $userId,
                    'status' => $status,
                    'cache_key' => $key
                ]);
                
                return $data;
            }
            
            Log::debug('Cache miss for exam questions', [
                'exam_id' => $examId,
                'user_id' => $userId,
                'status' => $status,
                'cache_key' => $key
            ]);
            
            return null;
        } catch (\Exception $e) {
            Log::error('Failed to retrieve cached questions', [
                'exam_id' => $examId,
                'user_id' => $userId,
                'status' => $status,
                'error' => $e->getMessage()
            ]);
            
            return null;
        }
    }

    /**
     * Cache questions for an exam.
     *
     * @param int $examId
     * @param int $userId
     * @param string $status
     * @param array $data
     * @param int $ttl Time to live in seconds
     * @return bool
     */
    public function cacheQuestions(int $examId, int $userId, string $status, array $data, int $ttl = self::DEFAULT_TTL): bool
    {
        try {
            $key = $this->getCacheKey($examId, $userId, $status);
            
            // Add metadata to cached data
            $cacheData = array_merge($data, [
                'cached_at' => now()->toISOString(),
                'cache_version' => self::CACHE_VERSION,
                'ttl' => $ttl
            ]);
            
            $success = Redis::setex($key, $ttl, json_encode($cacheData));
            
            Log::info('Cached exam questions', [
                'exam_id' => $examId,
                'user_id' => $userId,
                'status' => $status,
                'cache_key' => $key,
                'ttl' => $ttl,
                'success' => $success
            ]);
            
            return $success;
        } catch (\Exception $e) {
            Log::error('Failed to cache questions', [
                'exam_id' => $examId,
                'user_id' => $userId,
                'status' => $status,
                'error' => $e->getMessage()
            ]);
            
            return false;
        }
    }

    /**
     * Invalidate cache for specific exam and user.
     *
     * @param int $examId
     * @param int $userId
     * @param string|null $status If null, invalidates all statuses
     * @return bool
     */
    public function invalidateExamCache(int $examId, int $userId, ?string $status = null): bool
    {
        try {
            if ($status) {
                // Invalidate specific status
                $key = $this->getCacheKey($examId, $userId, $status);
                $result = Redis::del($key);
                
                Log::info('Invalidated specific exam cache', [
                    'exam_id' => $examId,
                    'user_id' => $userId,
                    'status' => $status,
                    'cache_key' => $key
                ]);
                
                return $result > 0;
            } else {
                // Invalidate all statuses for this exam and user
                $patterns = [
                    $this->getCacheKey($examId, $userId, 'start'),
                    $this->getCacheKey($examId, $userId, 'retry'),
                    $this->getCacheKey($examId, $userId, 'continue'),
                    $this->getCacheKey($examId, $userId, 'revision'),
                ];
                
                $deletedCount = 0;
                foreach ($patterns as $key) {
                    $deletedCount += Redis::del($key);
                }
                
                Log::info('Invalidated all exam cache for user', [
                    'exam_id' => $examId,
                    'user_id' => $userId,
                    'deleted_keys' => $deletedCount
                ]);
                
                return $deletedCount > 0;
            }
        } catch (\Exception $e) {
            Log::error('Failed to invalidate exam cache', [
                'exam_id' => $examId,
                'user_id' => $userId,
                'status' => $status,
                'error' => $e->getMessage()
            ]);
            
            return false;
        }
    }

    /**
     * Get cache statistics for monitoring.
     *
     * @return array
     */
    public function getCacheStats(): array
    {
        try {
            $info = Redis::info('memory');
            $keyspaceInfo = Redis::info('keyspace');
            
            $tenantId = tenant('id') ?? 'default';
            $pattern = implode(':', [
                self::CACHE_PREFIX,
                self::CACHE_VERSION,
                $tenantId,
                '*'
            ]);
            
            // Count exam cache keys
            $examCacheKeys = 0;
            $cursor = 0;
            
            do {
                $result = Redis::scan($cursor, ['match' => $pattern, 'count' => 100]);
                $cursor = $result[0];
                $examCacheKeys += count($result[1]);
            } while ($cursor != 0);
            
            return [
                'redis_memory_used' => $info['used_memory_human'] ?? 'N/A',
                'redis_memory_peak' => $info['used_memory_peak_human'] ?? 'N/A',
                'total_keys' => isset($keyspaceInfo['db0']) ? (int) explode('=', explode(',', $keyspaceInfo['db0'])[0])[1] : 0,
                'exam_cache_keys' => $examCacheKeys,
                'cache_prefix' => self::CACHE_PREFIX,
                'cache_version' => self::CACHE_VERSION,
                'default_ttl' => self::DEFAULT_TTL
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get cache stats', [
                'error' => $e->getMessage()
            ]);
            
            return [
                'error' => 'Failed to retrieve cache statistics'
            ];
        }
    }
}
