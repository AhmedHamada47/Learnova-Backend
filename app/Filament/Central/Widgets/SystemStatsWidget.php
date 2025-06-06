<?php

namespace App\Filament\Central\Widgets;

use App\Services\Analytics\AnalyticsService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SystemStatsWidget extends BaseWidget
{
    protected static ?string $pollingInterval = '60s';
    protected static bool $isLazy = true;
    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        return Cache::remember('central:system_stats', 600, function () {
            $analyticsService = app(AnalyticsService::class);
            $systemHealth = $analyticsService->getSystemStats();
            
            // Get aggregated data across all tenants
            $totalUsers = $this->getTotalUsersAcrossAllTenants();
            $totalCourses = $this->getTotalCoursesAcrossAllTenants();
            $systemUptime = $systemHealth['uptime'] ?? 0;
            $analyticsStatus = $systemHealth['status'] ?? 'unknown';

            // Calculate daily active users (last 24 hours)
            $dailyActiveUsers = $this->getDailyActiveUsers();
            
            return [
                Stat::make(__('dashboard.total_users'), number_format($totalUsers))
                    ->description(__('dashboard.across_all_tenants'))
                    ->descriptionIcon('heroicon-m-users')
                    ->color('primary'),

                Stat::make(__('dashboard.total_courses'), number_format($totalCourses))
                    ->description(__('dashboard.across_all_tenants'))
                    ->descriptionIcon('heroicon-m-academic-cap')
                    ->color('success'),

                Stat::make(__('dashboard.daily_active_users'), number_format($dailyActiveUsers))
                    ->description(__('dashboard.last_24_hours'))
                    ->descriptionIcon('heroicon-m-clock')
                    ->color('info'),

                Stat::make(__('dashboard.analytics_service'), ucfirst($analyticsStatus))
                    ->description($systemUptime > 0 
                        ? __('dashboard.uptime_hours', ['hours' => round($systemUptime / 3600, 1)])
                        : __('dashboard.service_unavailable')
                    )
                    ->descriptionIcon($analyticsStatus === 'healthy' 
                        ? 'heroicon-m-check-circle' 
                        : 'heroicon-m-exclamation-triangle'
                    )
                    ->color($analyticsStatus === 'healthy' ? 'success' : 'warning'),
            ];
        });
    }

    private function getTotalUsersAcrossAllTenants(): int
    {
        $totalUsers = 0;
        
        foreach (Tenant::all() as $tenant) {
            try {
                tenancy()->initialize($tenant);
                $totalUsers += DB::connection('tenant')->table('users')->count();
            } catch (\Exception $e) {
                // Skip if tenant database is not accessible
                continue;
            } finally {
                tenancy()->end();
            }
        }
        
        return $totalUsers;
    }

    private function getTotalCoursesAcrossAllTenants(): int
    {
        $totalCourses = 0;
        
        foreach (Tenant::all() as $tenant) {
            try {
                tenancy()->initialize($tenant);
                // Assuming courses table exists in tenant databases
                if (DB::connection('tenant')->getSchemaBuilder()->hasTable('courses')) {
                    $totalCourses += DB::connection('tenant')->table('courses')->count();
                }
            } catch (\Exception $e) {
                // Skip if tenant database is not accessible
                continue;
            } finally {
                tenancy()->end();
            }
        }
        
        return $totalCourses;
    }

    private function getDailyActiveUsers(): int
    {
        $activeUsers = 0;
        
        foreach (Tenant::all() as $tenant) {
            try {
                tenancy()->initialize($tenant);
                // Count users who have been active in the last 24 hours
                $activeUsers += DB::connection('tenant')
                    ->table('users')
                    ->where('updated_at', '>=', now()->subDay())
                    ->count();
            } catch (\Exception $e) {
                // Skip if tenant database is not accessible
                continue;
            } finally {
                tenancy()->end();
            }
        }
        
        return $activeUsers;
    }

    public static function canView(): bool
    {
        return auth('central')->check();
    }

    public function getHeading(): ?string
    {
        return __('dashboard.system_statistics');
    }
}
