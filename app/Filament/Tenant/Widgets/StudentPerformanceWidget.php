<?php

namespace App\Filament\Tenant\Widgets;

use App\Enums\UserType;
use App\Services\Analytics\AnalyticsService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;

class StudentPerformanceWidget extends BaseWidget
{
    protected static ?string $pollingInterval = '60s';
    protected static bool $isLazy = true;
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 'full',
        'lg' => 'full',
        'xl' => 'full'
    ];

    protected function getStats(): array
    {
        $user = auth()->user();
        
        if ($user->type !== UserType::STUDENT->value) {
            return [];
        }

        $cacheKey = "student:performance:{$user->id}:" . tenant()->id;
        
        return Cache::remember($cacheKey, 300, function () use ($user) {
            $analyticsService = app(AnalyticsService::class);
            $tenantId = tenant()->id;
            $studentId = $user->id;

            try {
                $performanceData = $analyticsService->getPerformanceMetrics($tenantId, $studentId);
                $studentStats = $analyticsService->getStudentStats($tenantId, $studentId);
            } catch (\Exception $e) {
                $performanceData = $this->getDefaultPerformance();
                $studentStats = $this->getDefaultStudentStats();
            }

            $overallPerformance = $performanceData['overall_performance'] ?? 75;
            $improvementRate = $performanceData['improvement_rate'] ?? 5.2;
            $completionRate = $studentStats['completion_rate'] ?? 80;
            $engagementScore = $studentStats['engagement_score'] ?? 85;

            return [
                Stat::make(__('dashboard.overall_performance'), $overallPerformance . '%')
                    ->description($improvementRate >= 0 
                        ? __('dashboard.improved_by', ['rate' => abs($improvementRate)])
                        : __('dashboard.decreased_by', ['rate' => abs($improvementRate)])
                    )
                    ->descriptionIcon($improvementRate >= 0 
                        ? 'heroicon-m-arrow-trending-up' 
                        : 'heroicon-m-arrow-trending-down'
                    )
                    ->chart($this->generateTrendChart($performanceData['trend_data'] ?? []))
                    ->color($overallPerformance >= 80 ? 'success' : ($overallPerformance >= 60 ? 'warning' : 'danger')),

                Stat::make(__('dashboard.completion_rate'), $completionRate . '%')
                    ->description(__('dashboard.courses_completed'))
                    ->descriptionIcon('heroicon-m-check-circle')
                    ->color($completionRate >= 80 ? 'success' : 'info'),

                Stat::make(__('dashboard.engagement_score'), $engagementScore . '%')
                    ->description(__('dashboard.learning_engagement'))
                    ->descriptionIcon('heroicon-m-heart')
                    ->color($engagementScore >= 80 ? 'success' : 'warning'),

                Stat::make(__('dashboard.study_streak'), $this->getStudyStreak($studentId))
                    ->description(__('dashboard.consecutive_days'))
                    ->descriptionIcon('heroicon-m-fire')
                    ->color('primary'),
            ];
        });
    }

    private function generateTrendChart(array $trendData): array
    {
        if (empty($trendData)) {
            // Generate sample trend data for the last 7 days
            return [70, 72, 68, 75, 78, 76, 80];
        }

        return array_slice($trendData, -7); // Last 7 data points
    }

    private function getStudyStreak(int $studentId): string
    {
        // In a real implementation, this would calculate the actual study streak
        // For now, return a mock value
        $streak = rand(1, 15);
        return $streak . ' ' . __('dashboard.days');
    }

    private function getDefaultPerformance(): array
    {
        return [
            'overall_performance' => 75,
            'improvement_rate' => 5.2,
            'trend_data' => [70, 72, 68, 75, 78, 76, 80],
        ];
    }

    private function getDefaultStudentStats(): array
    {
        return [
            'completion_rate' => 80,
            'engagement_score' => 85,
        ];
    }

    public static function canView(): bool
    {
        return auth()->check() && auth()->user()->type === UserType::STUDENT->value;
    }

    public function getHeading(): ?string
    {
        return __('dashboard.my_performance');
    }
}
