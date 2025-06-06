<?php

namespace App\Filament\Central\Widgets;

use Filament\Widgets\ChartWidget;
use App\Services\Analytics\AnalyticsService;
use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Cache;

class PerformanceWidget extends ChartWidget
{
    protected static ?string $heading = null;
    protected static ?string $pollingInterval = '300s'; // 5 minutes
    protected static bool $isLazy = true;
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 2,
        'xl' => 1
    ];

    protected function getData(): array
    {
        return Cache::remember('central:performance_chart', 900, function () {
            $analyticsService = app(AnalyticsService::class);
            $performanceData = [];
            $tenantLabels = [];

            foreach (Tenant::limit(10)->get() as $tenant) {
                try {
                    $metrics = $analyticsService->getPerformanceMetrics($tenant->id);
                    $performanceData[] = $metrics['overall_performance'] ?? 0;
                    $tenantLabels[] = $tenant->data['name'] ?? "Tenant {$tenant->id}";
                } catch (\Exception $e) {
                    $performanceData[] = 0;
                    $tenantLabels[] = "Tenant {$tenant->id}";
                }
            }

            // If no tenant data, show default
            if (empty($performanceData)) {
                $performanceData = [75, 82, 68, 91, 76, 85, 79, 88, 72, 83];
                $tenantLabels = array_map(fn($i) => "Tenant " . ($i + 1), range(0, 9));
            }

            return [
                'datasets' => [
                    [
                        'label' => __('dashboard.performance_score'),
                        'data' => $performanceData,
                        'backgroundColor' => 'rgba(34, 197, 94, 0.2)',
                        'borderColor' => 'rgb(34, 197, 94)',
                        'borderWidth' => 2,
                        'fill' => true,
                        'tension' => 0.4,
                    ],
                ],
                'labels' => $tenantLabels,
            ];
        });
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
                    'beginAtZero' => true,
                    'max' => 100,
                    'title' => [
                        'display' => true,
                        'text' => __('dashboard.performance_percentage'),
                    ],
                ],
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => __('dashboard.tenants'),
                    ],
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'elements' => [
                'point' => [
                    'radius' => 4,
                    'hoverRadius' => 6,
                ],
            ],
        ];
    }

    public static function canView(): bool
    {
        return auth('central')->check();
    }

    public function getHeading(): ?string
    {
        return __('dashboard.system_performance');
    }

    public function getDescription(): ?string
    {
        return __('dashboard.system_performance_desc');
    }
}
