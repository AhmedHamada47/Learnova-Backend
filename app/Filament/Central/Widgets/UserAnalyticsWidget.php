<?php

namespace App\Filament\Central\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class UserAnalyticsWidget extends ChartWidget
{
    protected static ?string $heading = null;
    protected static ?string $pollingInterval = '60s';
    protected static bool $isLazy = true;
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 2,
        'xl' => 1
    ];

    protected function getData(): array
    {
        return Cache::remember('central:user_analytics', 600, function () {
            $userTypeDistribution = $this->getUserTypeDistribution();
            $tenantUserCounts = $this->getTenantUserCounts();

            return [
                'datasets' => [
                    [
                        'label' => __('dashboard.user_types'),
                        'data' => array_values($userTypeDistribution),
                        'backgroundColor' => [
                            'rgb(99, 102, 241)',   // Indigo for moderators
                            'rgb(34, 197, 94)',    // Green for instructors  
                            'rgb(59, 130, 246)',   // Blue for students
                        ],
                        'borderColor' => [
                            'rgb(99, 102, 241)',
                            'rgb(34, 197, 94)', 
                            'rgb(59, 130, 246)',
                        ],
                        'borderWidth' => 2,
                    ],
                ],
                'labels' => [
                    __('dashboard.moderators'),
                    __('dashboard.instructors'),
                    __('dashboard.students'),
                ],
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
                        'padding' => 20,
                    ],
                ],
            ],
        ];
    }

    private function getUserTypeDistribution(): array
    {
        $distribution = [
            'moderator' => 0,
            'instructor' => 0,
            'student' => 0,
        ];

        foreach (Tenant::all() as $tenant) {
            try {
                tenancy()->initialize($tenant);
                
                $counts = DB::connection('tenant')
                    ->table('users')
                    ->select('type', DB::raw('count(*) as total'))
                    ->groupBy('type')
                    ->pluck('total', 'type')
                    ->toArray();

                foreach ($counts as $type => $count) {
                    if (isset($distribution[$type])) {
                        $distribution[$type] += $count;
                    }
                }
            } catch (\Exception $e) {
                // Skip if tenant database is not accessible
                continue;
            } finally {
                tenancy()->end();
            }
        }

        return $distribution;
    }

    private function getTenantUserCounts(): array
    {
        $tenantCounts = [];

        foreach (Tenant::all() as $tenant) {
            try {
                tenancy()->initialize($tenant);
                $count = DB::connection('tenant')->table('users')->count();
                $tenantCounts[$tenant->id] = $count;
            } catch (\Exception $e) {
                $tenantCounts[$tenant->id] = 0;
            } finally {
                tenancy()->end();
            }
        }

        return $tenantCounts;
    }

    public static function canView(): bool
    {
        return auth('central')->check();
    }

    public function getHeading(): ?string
    {
        return __('dashboard.user_distribution');
    }

    public function getDescription(): ?string
    {
        return __('dashboard.user_distribution_desc');
    }
}
