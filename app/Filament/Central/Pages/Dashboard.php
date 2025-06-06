<?php

namespace App\Filament\Central\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use App\Filament\Central\Widgets\TenantOverviewWidget;
use App\Filament\Central\Widgets\SystemStatsWidget;
use App\Filament\Central\Widgets\UserAnalyticsWidget;
use App\Filament\Central\Widgets\PerformanceWidget;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static ?int $navigationSort = -2;

    public static function getNavigationLabel(): string
    {
        return __('filament/common.dashboard');
    }

    public function getTitle(): string
    {
        return __('filament/common.dashboard');
    }

    public function getColumns(): int | string | array
    {
        return [
            'default' => 1,
            'sm' => 2,
            'md' => 3,
            'lg' => 4,
            'xl' => 6
        ];
    }

    public function getWidgets(): array
    {
        return [
            TenantOverviewWidget::class,
            SystemStatsWidget::class,
            UserAnalyticsWidget::class,
            PerformanceWidget::class,
        ];
    }
}
