<?php

namespace App\Filament\Tenant\Widgets;

use App\Enums\UserType;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

class LearningProgressChartWidget extends ChartWidget
{
    protected static ?string $heading = null;
    protected static ?string $pollingInterval = '600s'; // 10 minutes
    protected static bool $isLazy = true;
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 1,
        'lg' => 1,
        'xl' => 1
    ];

    protected function getData(): array
    {
        $user = auth()->user();
        
        if (!in_array($user->type, [UserType::STUDENT->value, UserType::INSTRUCTOR->value])) {
            return ['datasets' => [], 'labels' => []];
        }

        $cacheKey = "learning_progress_chart:" . tenant()->id . ":" . $user->id;
        
        return Cache::remember($cacheKey, 600, function () use ($user) {
            return match ($user->type) {
                UserType::STUDENT->value => $this->getStudentProgressData(),
                UserType::INSTRUCTOR->value => $this->getInstructorProgressData(),
                default => ['datasets' => [], 'labels' => []],
            };
        });
    }

    private function getStudentProgressData(): array
    {
        // Mock data - in real implementation, query actual progress
        $weeklyProgress = [65, 72, 68, 75, 78, 82, 85, 88, 84, 89, 92, 94];
        $labels = [];
        
        // Generate last 12 weeks
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subWeeks($i);
            $labels[] = $date->format('M j');
        }

        return [
            'datasets' => [
                [
                    'label' => __('dashboard.charts.learning_progress'),
                    'data' => $weeklyProgress,
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'borderColor' => 'rgb(59, 130, 246)',
                    'borderWidth' => 3,
                    'fill' => true,
                    'tension' => 0.4,
                    'pointBackgroundColor' => 'rgb(59, 130, 246)',
                    'pointBorderColor' => 'rgb(255, 255, 255)',
                    'pointBorderWidth' => 2,
                    'pointRadius' => 4,
                ],
            ],
            'labels' => $labels,
        ];
    }

    private function getInstructorProgressData(): array
    {
        // Mock data for instructor - showing student performance in their courses
        $averageScores = [78, 80, 75, 82, 84, 79, 85, 87, 83, 88, 90, 89];
        $labels = [];
        
        // Generate last 12 weeks
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subWeeks($i);
            $labels[] = $date->format('M j');
        }

        return [
            'datasets' => [
                [
                    'label' => __('dashboard.charts.student_performance'),
                    'data' => $averageScores,
                    'backgroundColor' => 'rgba(34, 197, 94, 0.1)',
                    'borderColor' => 'rgb(34, 197, 94)',
                    'borderWidth' => 3,
                    'fill' => true,
                    'tension' => 0.4,
                    'pointBackgroundColor' => 'rgb(34, 197, 94)',
                    'pointBorderColor' => 'rgb(255, 255, 255)',
                    'pointBorderWidth' => 2,
                    'pointRadius' => 4,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'interaction' => [
                'intersect' => false,
                'mode' => 'index',
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => false,
                    'min' => 50,
                    'max' => 100,
                    'title' => [
                        'display' => true,
                        'text' => __('dashboard.charts.percentage'),
                    ],
                    'grid' => [
                        'color' => 'rgba(0, 0, 0, 0.1)',
                    ],
                ],
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => __('dashboard.charts.weeks'),
                    ],
                    'grid' => [
                        'display' => false,
                    ],
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
            ],
            'elements' => [
                'point' => [
                    'hoverRadius' => 8,
                ],
            ],
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();
        return $user && in_array($user->type, [UserType::STUDENT->value, UserType::INSTRUCTOR->value]);
    }

    public function getHeading(): ?string
    {
        $user = auth()->user();
        return match ($user->type) {
            UserType::STUDENT->value => __('dashboard.charts.my_progress'),
            UserType::INSTRUCTOR->value => __('dashboard.charts.class_performance'),
            default => __('dashboard.charts.progress_overview'),
        };
    }

    public function getDescription(): ?string
    {
        $user = auth()->user();
        return match ($user->type) {
            UserType::STUDENT->value => __('dashboard.charts.weekly_learning_progress'),
            UserType::INSTRUCTOR->value => __('dashboard.charts.average_student_scores'),
            default => null,
        };
    }
}
