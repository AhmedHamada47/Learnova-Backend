<?php

namespace App\Filament\Central\Widgets;

use App\Services\Analytics\AnalyticsService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Cache;

class TenantOverviewWidget extends BaseWidget
{
    protected static ?string $pollingInterval = '30s';
    protected static bool $isLazy = true;
    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        return Cache::remember('central:tenant_overview', 300, function () {
            $totalTenants = Tenant::count();
            $activeTenants = Tenant::whereHas('domains')->count();
            $recentTenants = Tenant::where('created_at', '>=', now()->subDays(7))->count();
            
            // Calculate growth percentage
            $previousWeekTenants = Tenant::where('created_at', '>=', now()->subDays(14))
                ->where('created_at', '<', now()->subDays(7))
                ->count();
            
            $growthPercentage = $previousWeekTenants > 0 
                ? round((($recentTenants - $previousWeekTenants) / $previousWeekTenants) * 100, 1)
                : 0;

            return [
                Stat::make(__('dashboard.total_tenants'), $totalTenants)
                    ->description(__('dashboard.total_tenants_desc'))
                    ->descriptionIcon('heroicon-m-building-office-2')
                    ->color('primary'),

                Stat::make(__('dashboard.active_tenants'), $activeTenants)
                    ->description(__('dashboard.active_tenants_desc'))
                    ->descriptionIcon('heroicon-m-check-circle')
                    ->color('success'),

                Stat::make(__('dashboard.new_tenants_week'), $recentTenants)
                    ->description($growthPercentage >= 0 
                        ? __('dashboard.growth_increase', ['percent' => $growthPercentage])
                        : __('dashboard.growth_decrease', ['percent' => abs($growthPercentage)])
                    )
                    ->descriptionIcon($growthPercentage >= 0 
                        ? 'heroicon-m-arrow-trending-up' 
                        : 'heroicon-m-arrow-trending-down'
                    )
                    ->color($growthPercentage >= 0 ? 'success' : 'danger'),

                Stat::make(__('dashboard.utilization_rate'), round(($activeTenants / max($totalTenants, 1)) * 100, 1) . '%')
                    ->description(__('dashboard.utilization_rate_desc'))
                    ->descriptionIcon('heroicon-m-chart-bar')
                    ->color('info'),
            ];
        });
    }

    public static function canView(): bool
    {
        return auth('central')->check();
    }

    public function getHeading(): ?string
    {
        return __('dashboard.tenant_overview');
    }
}
