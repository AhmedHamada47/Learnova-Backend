<?php

namespace App\Filament\Tenant\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use App\Filament\Tenant\Widgets\WelcomeWidget;
use App\Filament\Tenant\Widgets\QuickActionsWidget;
use App\Filament\Tenant\Widgets\RecentActivityWidget;
use App\Filament\Tenant\Widgets\TenantStatsOverviewWidget;
use App\Filament\Tenant\Widgets\LearningProgressChartWidget;
use App\Filament\Tenant\Widgets\StudentPerformanceWidget;
use App\Filament\Tenant\Widgets\CourseProgressWidget;
use App\Enums\UserType;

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
            'sm' => 1,
            'md' => 2,
            'lg' => 3,
            'xl' => 3,
            '2xl' => 4
        ];
    }

    public function getWidgets(): array
    {
        $baseWidgets = [
            WelcomeWidget::class,
            TenantStatsOverviewWidget::class,
            QuickActionsWidget::class,
            RecentActivityWidget::class,
            LearningProgressChartWidget::class,
        ];

        $user = auth()->user();
        
        if ($user && $user->type === UserType::STUDENT->value) {
            $baseWidgets[] = StudentPerformanceWidget::class;
            $baseWidgets[] = CourseProgressWidget::class;
        }

        return $baseWidgets;
    }
}
