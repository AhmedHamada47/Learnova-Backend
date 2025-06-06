<?php

namespace App\Filament\Tenant\Widgets;

use App\Enums\UserType;
use App\Services\Analytics\AnalyticsService;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

class CourseProgressWidget extends ChartWidget
{
    protected static ?string $heading = null;
    protected static ?string $pollingInterval = '120s';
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
        
        if ($user->type !== UserType::STUDENT->value) {
            return ['datasets' => [], 'labels' => []];
        }

        $cacheKey = "student:course_progress:{$user->id}:" . tenant()->id;
        
        return Cache::remember($cacheKey, 600, function () use ($user) {
            $courseProgress = $this->getCourseProgress($user->id);
            
            if (empty($courseProgress)) {
                $courseProgress = $this->getDefaultCourseProgress();
            }

            $labels = array_map(fn($course) => $course['name'], $courseProgress);
            $progressData = array_map(fn($course) => $course['progress'], $courseProgress);
            $colors = array_map(fn($progress) => $this->getProgressColor($progress), $progressData);

            return [
                'datasets' => [
                    [
                        'label' => __('dashboard.course_progress'),
                        'data' => $progressData,
                        'backgroundColor' => $colors,
                        'borderColor' => $colors,
                        'borderWidth' => 2,
                    ],
                ],
                'labels' => $labels,
            ];
        });
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => [
                        'usePointStyle' => true,
                        'padding' => 15,
                        'font' => [
                            'size' => 12,
                        ],
                    ],
                ],
            ],
            'cutout' => '60%',
        ];
    }

    private function getCourseProgress(int $studentId): array
    {
        // In a real implementation, this would query the student's course progress
        // For now, return mock data
        return [];
    }

    private function getDefaultCourseProgress(): array
    {
        return [
            ['name' => __('dashboard.mathematics'), 'progress' => 85],
            ['name' => __('dashboard.physics'), 'progress' => 72],
            ['name' => __('dashboard.chemistry'), 'progress' => 90],
            ['name' => __('dashboard.biology'), 'progress' => 68],
            ['name' => __('dashboard.english'), 'progress' => 78],
        ];
    }

    private function getProgressColor(int $progress): string
    {
        if ($progress >= 90) {
            return 'rgb(34, 197, 94)'; // Green
        } elseif ($progress >= 70) {
            return 'rgb(59, 130, 246)'; // Blue
        } elseif ($progress >= 50) {
            return 'rgb(245, 158, 11)'; // Yellow
        } else {
            return 'rgb(239, 68, 68)'; // Red
        }
    }

    public static function canView(): bool
    {
        return auth()->check() && auth()->user()->type === UserType::STUDENT->value;
    }

    public function getHeading(): ?string
    {
        return __('dashboard.course_progress');
    }

    public function getDescription(): ?string
    {
        return __('dashboard.course_progress_desc');
    }
}
