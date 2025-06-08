<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Enums\UserType;
use Exception;

class AITrainingService
{
    private string $baseUrl;
    private int $timeout;
    private int $cacheTimeout;

    public function __construct()
    {
        $this->baseUrl = config('services.ai_student_insights.url', 'http://localhost:8001');
        $this->timeout = config('services.ai_student_insights.timeout', 30); // Longer timeout for training
        $this->cacheTimeout = config('services.ai_student_insights.cache_timeout', 600); // 10 minutes
    }

    /**
     * Train or update a machine learning model
     */
    public function trainModel(
        int $tenantId,
        string $mlModelType,
        string $version,
        bool $forceRetrain = false
    ): array {
        try {
            $this->validateModeratorAccess();
            $this->validateTrainingParameters($tenantId, $mlModelType, $version);
            
            $url = "{$this->baseUrl}/api/v1/training/train";
            $data = [
                'tenant_id' => (string) $tenantId,
                'ml_model_type' => $mlModelType,
                'version' => $version,
                'force_retrain' => $forceRetrain
            ];

            $response = Http::timeout($this->timeout)
                ->withHeaders(['accept-language' => app()->getLocale()])
                ->post($url, $data);

            if ($response->successful()) {
                $result = $response->json();
                $this->clearModelCache($tenantId);
                
                Log::info('ML model training initiated successfully', [
                    'tenant_id' => $tenantId,
                    'model_type' => $mlModelType,
                    'version' => $version
                ]);
                
                return $result;
            }

            return $this->getDefaultTrainingResponse($tenantId, $mlModelType, $version, 'Training failed to start');
            
        } catch (Exception $e) {
            Log::error('AI service connection failed for ML model training', [
                'error' => $e->getMessage(),
                'tenant_id' => $tenantId
            ]);

            return $this->getDefaultTrainingResponse($tenantId, $mlModelType, $version, 'Service unavailable');
        }
    }

    /**
     * List available models for a tenant
     */
    public function listModels(int $tenantId, string $mlModelType = null): array
    {
        $cacheKey = "ai_training:models:{$tenantId}:" . ($mlModelType ?? 'all');
        
        return Cache::remember($cacheKey, $this->cacheTimeout, function () use ($tenantId, $mlModelType) {
            try {
                $url = "{$this->baseUrl}/api/v1/training/models/{$tenantId}";
                $params = [];
                
                if ($mlModelType) {
                    $params['ml_model_type'] = $mlModelType;
                }

                $response = Http::timeout($this->timeout)
                    ->withHeaders(['accept-language' => app()->getLocale()])
                    ->get($url, $params);

                if ($response->successful()) {
                    return $response->json();
                }

                return $this->getDefaultModelsResponse();
                
            } catch (Exception $e) {
                Log::error('AI service connection failed for ML models listing', [
                    'error' => $e->getMessage(),
                    'tenant_id' => $tenantId
                ]);

                return $this->getDefaultModelsResponse();
            }
        });
    }

    /**
     * Delete a specific model version
     */
    public function deleteModel(int $tenantId, string $mlModelType, string $version): array
    {
        try {
            $this->validateModeratorAccess();
            $this->validateModelParameters($tenantId, $mlModelType, $version);
            
            $url = "{$this->baseUrl}/api/v1/training/models/{$tenantId}/{$mlModelType}/{$version}";

            $response = Http::timeout($this->timeout)
                ->withHeaders(['accept-language' => app()->getLocale()])
                ->delete($url);

            if ($response->successful()) {
                $this->clearModelCache($tenantId);
                
                Log::info('ML model deleted successfully', [
                    'tenant_id' => $tenantId,
                    'model_type' => $mlModelType,
                    'version' => $version
                ]);
                
                return [
                    'success' => true,
                    'message' => 'Model deleted successfully'
                ];
            }

            return ['success' => false, 'message' => 'Failed to delete model'];
            
        } catch (Exception $e) {
            Log::error('AI service connection failed for ML model deletion', [
                'error' => $e->getMessage(),
                'tenant_id' => $tenantId
            ]);

            return ['success' => false, 'message' => 'Service unavailable'];
        }
    }

    /**
     * Clear model cache for tenant
     */
    public function clearModelCache(int $tenantId): void
    {
        $patterns = [
            "ai_training:models:{$tenantId}:*",
            "ai_training:metrics:{$tenantId}:*"
        ];

        foreach ($patterns as $pattern) {
            $keys = Cache::getRedis()->keys($pattern);
            if (!empty($keys)) {
                Cache::getRedis()->del($keys);
            }
        }
    }

    /**
     * Validate moderator access
     */
    private function validateModeratorAccess(): void
    {
        $user = auth()->user();
        
        if (!$user) {
            throw new \Illuminate\Auth\Access\AuthorizationException('Authentication required');
        }
        
        if ($user->type !== UserType::MODERATOR->value) {
            throw new \Illuminate\Auth\Access\AuthorizationException('Moderator access required');
        }
    }

    /**
     * Validate training parameters
     */
    private function validateTrainingParameters(int $tenantId, string $mlModelType, string $version): void
    {
        if ($tenantId <= 0) {
            throw new \InvalidArgumentException('Tenant ID must be positive');
        }
        
        $validModelTypes = ['weakness_identifier', 'quiz_recommender'];
        if (!in_array($mlModelType, $validModelTypes)) {
            throw new \InvalidArgumentException('Invalid model type');
        }
        
        if (empty($version) || !preg_match('/^\d+\.\d+\.\d+$/', $version)) {
            throw new \InvalidArgumentException('Version must be in semantic versioning format');
        }
    }

    /**
     * Validate model parameters
     */
    private function validateModelParameters(int $tenantId, string $mlModelType, string $version): void
    {
        $this->validateTrainingParameters($tenantId, $mlModelType, $version);
    }

    /**
     * Default responses
     */
    private function getDefaultTrainingResponse(int $tenantId, string $mlModelType, string $version, string $message): array
    {
        return [
            'status' => 'error',
            'task_id' => null,
            'ml_model_type' => $mlModelType,
            'version' => $version,
            'message' => $message
        ];
    }

    private function getDefaultModelsResponse(): array
    {
        return [
            'models' => [],
            'total_count' => 0,
            'message' => 'لا توجد نماذج متاحة' // No models available
        ];
    }
}
