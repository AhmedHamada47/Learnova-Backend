<?php

namespace App\Services\Tenant\Examination;

use App\Enums\QuestionType;
use App\Models\Tenant\Examination\Question;
use App\Services\Tenant\Examination\QuestionBuilders\QuestionBuilder;
use App\Services\Tenant\Examination\QuestionBuilders\QuestionBuilderFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Exception;

class QuestionFactoryService
{
    /**
     * Cache prefix for question data.
     */
    private const CACHE_PREFIX = 'question_data';
    
    /**
     * Cache TTL in seconds (15 minutes).
     */
    private const CACHE_TTL = 900;

    /**
     * Create a single question with caching support.
     *
     * @param Question $question
     * @param bool $useCache Whether to use cache for this request
     * @return array
     * @throws Exception
     */
    public function createQuestion(Question $question, bool $useCache = true): array
    {
        $cacheKey = $this->getCacheKey($question->id, 'standard');
        
        if ($useCache) {
            try {
                $cachedData = Cache::get($cacheKey);
                if ($cachedData !== null) {
                    Log::debug('Question data retrieved from cache', [
                        'question_id' => $question->id,
                        'cache_key' => $cacheKey
                    ]);
                    return $cachedData;
                }
            } catch (Exception $e) {
                Log::warning('Cache retrieval failed for question', [
                    'question_id' => $question->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        try {
            $questionData = QuestionBuilderFactory::buildQuestionData($question);
            
            if ($useCache) {
                try {
                    Cache::put($cacheKey, $questionData, self::CACHE_TTL);
                    Log::debug('Question data cached', [
                        'question_id' => $question->id,
                        'cache_key' => $cacheKey
                    ]);
                } catch (Exception $e) {
                    Log::warning('Cache storage failed for question', [
                        'question_id' => $question->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            return $questionData;
            
        } catch (Exception $e) {
            Log::error('Failed to create question data', [
                'question_id' => $question->id,
                'question_type' => $question->type,
                'error' => $e->getMessage()
            ]);
            throw new Exception("Failed to create question data for question ID {$question->id}: " . $e->getMessage());
        }
    }

    /**
     * Create a revision question with answer visibility controls.
     *
     * @param Question $question
     * @param bool $showCorrectAnswers
     * @param bool $showExplanation
     * @param bool $useCache Whether to use cache for this request
     * @return array
     * @throws Exception
     */
    public function createRevisionQuestion(
        Question $question, 
        bool $showCorrectAnswers = false, 
        bool $showExplanation = false, 
        bool $useCache = true
    ): array {
        $cacheKey = $this->getCacheKey($question->id, 'revision', [
            'show_correct' => $showCorrectAnswers,
            'show_explanation' => $showExplanation
        ]);
        
        if ($useCache) {
            try {
                $cachedData = Cache::get($cacheKey);
                if ($cachedData !== null) {
                    Log::debug('Revision question data retrieved from cache', [
                        'question_id' => $question->id,
                        'cache_key' => $cacheKey
                    ]);
                    return $cachedData;
                }
            } catch (Exception $e) {
                Log::warning('Cache retrieval failed for revision question', [
                    'question_id' => $question->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        try {
            $questionData = QuestionBuilderFactory::buildRevisionData(
                $question, 
                $showCorrectAnswers, 
                $showExplanation
            );
            
            if ($useCache) {
                try {
                    Cache::put($cacheKey, $questionData, self::CACHE_TTL);
                    Log::debug('Revision question data cached', [
                        'question_id' => $question->id,
                        'cache_key' => $cacheKey
                    ]);
                } catch (Exception $e) {
                    Log::warning('Cache storage failed for revision question', [
                        'question_id' => $question->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            return $questionData;
            
        } catch (Exception $e) {
            Log::error('Failed to create revision question data', [
                'question_id' => $question->id,
                'question_type' => $question->type,
                'error' => $e->getMessage()
            ]);
            throw new Exception("Failed to create revision question data for question ID {$question->id}: " . $e->getMessage());
        }
    }

    /**
     * Create multiple questions efficiently with bulk caching.
     *
     * @param Collection $questions
     * @param bool $useCache Whether to use cache for this request
     * @return array
     * @throws Exception
     */
    public function createQuestionsCollection(Collection $questions, bool $useCache = true): array
    {
        if ($questions->isEmpty()) {
            return [];
        }

        $questionData = [];
        $cacheKeys = [];
        $uncachedQuestions = collect();

        // Prepare cache keys and check for cached data
        if ($useCache) {
            foreach ($questions as $question) {
                $cacheKey = $this->getCacheKey($question->id, 'standard');
                $cacheKeys[$question->id] = $cacheKey;
            }

            try {
                $cachedData = Cache::many(array_values($cacheKeys));
                
                foreach ($questions as $question) {
                    $cacheKey = $cacheKeys[$question->id];
                    if (isset($cachedData[$cacheKey]) && $cachedData[$cacheKey] !== null) {
                        $questionData[] = $cachedData[$cacheKey];
                    } else {
                        $uncachedQuestions->push($question);
                    }
                }
                
                Log::debug('Bulk cache check completed', [
                    'total_questions' => $questions->count(),
                    'cached_questions' => $questions->count() - $uncachedQuestions->count(),
                    'uncached_questions' => $uncachedQuestions->count()
                ]);
            } catch (Exception $e) {
                Log::warning('Bulk cache retrieval failed', [
                    'error' => $e->getMessage()
                ]);
                $uncachedQuestions = $questions;
            }
        } else {
            $uncachedQuestions = $questions;
        }

        // Process uncached questions
        $newCacheData = [];
        foreach ($uncachedQuestions as $question) {
            try {
                $data = QuestionBuilderFactory::buildQuestionData($question);
                $questionData[] = $data;
                
                if ($useCache && isset($cacheKeys[$question->id])) {
                    $newCacheData[$cacheKeys[$question->id]] = $data;
                }
            } catch (Exception $e) {
                Log::error('Failed to create question data in collection', [
                    'question_id' => $question->id,
                    'question_type' => $question->type,
                    'error' => $e->getMessage()
                ]);
                throw new Exception("Failed to create question data for question ID {$question->id}: " . $e->getMessage());
            }
        }

        // Bulk cache new data
        if ($useCache && !empty($newCacheData)) {
            try {
                $cacheData = [];
                foreach ($newCacheData as $cacheKey => $data) {
                    $cacheData[$cacheKey] = $data;
                }
                Cache::putMany($cacheData, self::CACHE_TTL);
                
                Log::debug('Bulk cache storage completed', [
                    'cached_items' => count($newCacheData)
                ]);
            } catch (Exception $e) {
                Log::warning('Bulk cache storage failed', [
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $questionData;
    }

    /**
     * Create multiple revision questions efficiently.
     *
     * @param Collection $questions
     * @param bool $showCorrectAnswers
     * @param bool $showExplanation
     * @param bool $useCache Whether to use cache for this request
     * @return array
     * @throws Exception
     */
    public function createRevisionQuestionsCollection(
        Collection $questions, 
        bool $showCorrectAnswers = false, 
        bool $showExplanation = false, 
        bool $useCache = true
    ): array {
        if ($questions->isEmpty()) {
            return [];
        }

        $questionData = [];
        
        foreach ($questions as $question) {
            $data = $this->createRevisionQuestion(
                $question, 
                $showCorrectAnswers, 
                $showExplanation, 
                $useCache
            );
            $questionData[] = $data;
        }

        return $questionData;
    }

    /**
     * Get the appropriate question builder for a specific type.
     *
     * @param string $type
     * @return QuestionBuilder
     * @throws InvalidArgumentException
     */
    public function getBuilderForType(string $type): QuestionBuilder
    {
        return QuestionBuilderFactory::getBuilderByType($type);
    }

    /**
     * Get all supported question types.
     *
     * @return array
     */
    public function getSupportedTypes(): array
    {
        return QuestionBuilderFactory::getSupportedTypes();
    }

    /**
     * Clear cache for a specific question.
     *
     * @param int $questionId
     * @return void
     */
    public function clearQuestionCache(int $questionId): void
    {
        try {
            $patterns = [
                $this->getCacheKey($questionId, 'standard'),
                $this->getCacheKey($questionId, 'revision', ['show_correct' => true, 'show_explanation' => true]),
                $this->getCacheKey($questionId, 'revision', ['show_correct' => true, 'show_explanation' => false]),
                $this->getCacheKey($questionId, 'revision', ['show_correct' => false, 'show_explanation' => true]),
                $this->getCacheKey($questionId, 'revision', ['show_correct' => false, 'show_explanation' => false]),
            ];
            
            foreach ($patterns as $key) {
                Cache::forget($key);
            }
            
            Log::debug('Question cache cleared', [
                'question_id' => $questionId
            ]);
        } catch (Exception $e) {
            Log::warning('Failed to clear question cache', [
                'question_id' => $questionId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Clear all question cache data.
     *
     * @return void
     */
    public function clearAllCache(): void
    {
        try {
            // In a real application, you might want to use cache tags for more efficient clearing
            // For now, we'll use a simple approach
            Cache::flush();
            
            Log::info('All question cache cleared');
        } catch (Exception $e) {
            Log::warning('Failed to clear all question cache', [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Generate cache key for question data.
     *
     * @param int $questionId
     * @param string $type
     * @param array $options
     * @return string
     */
    private function getCacheKey(int $questionId, string $type, array $options = []): string
    {
        $keyParts = [self::CACHE_PREFIX, $questionId, $type];
        
        if (!empty($options)) {
            ksort($options);
            $keyParts[] = md5(serialize($options));
        }
        
        return implode('_', $keyParts);
    }

    /**
     * Get cache statistics for monitoring.
     *
     * @return array
     */
    public function getCacheStats(): array
    {
        // This is a simplified implementation
        // In a production environment, you might want more detailed stats
        return [
            'cache_prefix' => self::CACHE_PREFIX,
            'cache_ttl' => self::CACHE_TTL,
            'supported_types' => $this->getSupportedTypes(),
        ];
    }
}
