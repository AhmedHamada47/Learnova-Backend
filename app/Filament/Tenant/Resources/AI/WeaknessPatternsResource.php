<?php

namespace App\Filament\Tenant\Resources\AI;

use App\Filament\Tenant\Resources\AI\WeaknessPatternsResource\Pages;
use App\Services\AI\AIWeaknessService;
use App\Enums\UserType;
use Filament\Resources\Resource;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class WeaknessPatternsResource extends Resource
{
    protected static ?string $model = null; // We don't use a traditional model
    
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    
    protected static ?string $navigationGroup = 'AI Analytics';
    
    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('ai-weakness.navigation.weakness_patterns');
    }

    public static function getModelLabel(): string
    {
        return __('ai-weakness.labels.weakness_pattern');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ai-weakness.labels.weakness_patterns');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWeaknessPatterns::route('/'),
            'analytics' => Pages\WeaknessPatternsAnalytics::route('/analytics'),
        ];
    }

    /**
     * Get course options for filtering
     */
    public static function getCourseOptions(): array
    {
        // In a real implementation, get actual courses from the database
        // For now, return some mock courses
        return [
            1 => 'Mathematics - Grade 10',
            2 => 'Physics - Grade 11',
            3 => 'Chemistry - Grade 12',
            4 => 'Biology - Grade 10',
        ];
    }

    /**
     * Get instructor's courses
     */
    public static function getInstructorCourses(int $userId): array
    {
        // In a real implementation, get courses taught by this instructor
        return [1, 2, 3, 4]; // Mock data
    }

    /**
     * Identify new weakness patterns
     */
    public static function identifyNewPatterns(array $data): void
    {
        $weaknessService = app(AIWeaknessService::class);
        
        $result = $weaknessService->identifyPatterns(
            tenant()->id,
            $data['course_id'] ?? null,
            $data['min_students'] ?? 5
        );
        
        if ($result['status'] === 'success') {
            Notification::make()
                ->title(__('ai-weakness.notifications.patterns_identified'))
                ->body(__('ai-weakness.notifications.patterns_identified_body', [
                    'count' => count($result['patterns'] ?? []),
                    'students' => $result['total_students_analyzed'] ?? 0
                ]))
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title(__('ai-weakness.notifications.identification_failed'))
                ->body($result['message'] ?? __('ai-weakness.notifications.identification_failed_body'))
                ->danger()
                ->send();
        }
    }

    /**
     * Export selected patterns
     */
    public static function exportPatterns(Collection $records): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function () use ($records) {
            echo "Pattern ID,Cluster,Student Count,Severity,Description,Weak Areas,Flagged\n";
            
            foreach ($records as $record) {
                echo sprintf(
                    "%s,%s,%s,%s,\"%s\",\"%s\",%s\n",
                    $record['pattern_id'],
                    $record['cluster'],
                    $record['student_count'],
                    $record['severity'],
                    str_replace('"', '""', $record['description']),
                    implode(';', $record['weak_course_ideas'] ?? []),
                    $record['flagged'] ? 'Yes' : 'No'
                );
            }
        }, 'weakness-patterns-' . date('Y-m-d') . '.csv');
    }

    /**
     * Export all patterns
     */
    public static function exportAllPatterns(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $weaknessService = app(AIWeaknessService::class);
        $patterns = collect($weaknessService->getPatterns(tenant()->id, null, 1000));
        
        return static::exportPatterns($patterns);
    }

    /**
     * Check if user can access this resource
     */
    public static function canAccess(): bool
    {
        $user = Auth::user();
        
        return $user && in_array($user->type, [
            UserType::MODERATOR->value,
            UserType::INSTRUCTOR->value,
        ]);
    }

    /**
     * Get navigation badge
     */
    public static function getNavigationBadge(): ?string
    {
        try {
            $weaknessService = app(AIWeaknessService::class);
            // Get all patterns first to show total count
            $allPatterns = $weaknessService->getPatterns(tenant()->id, null, 20);
            $totalCount = count($allPatterns);
            
            // If no patterns at all, don't show badge
            if ($totalCount === 0) {
                return null;
            }
            
            // Count critical patterns for badge color determination
            $criticalPatterns = collect($allPatterns)->filter(function ($pattern) {
                return ($pattern['severity'] ?? 0) >= 7;
            });
            
            $criticalCount = count($criticalPatterns);
            
            // Show critical count if any exist, otherwise show total
            return $criticalCount > 0 ? (string) $criticalCount : (string) $totalCount;
        } catch (\Exception $e) {
            // If service is unavailable, don't show badge
            return null;
        }
    }

    /**
     * Get navigation badge color
     */
    public static function getNavigationBadgeColor(): string|array|null
    {
        try {
            $weaknessService = app(AIWeaknessService::class);
            $criticalPatterns = $weaknessService->getCriticalPatterns(tenant()->id);
            
            // Red for critical patterns, blue for general patterns
            return count($criticalPatterns) > 0 ? 'danger' : 'primary';
        } catch (\Exception $e) {
            return 'primary';
        }
    }
}
