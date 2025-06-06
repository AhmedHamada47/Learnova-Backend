<?php

namespace App\Filament\Tenant\Widgets;

use App\Enums\UserType;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TenantStatsOverviewWidget extends BaseWidget
{
    protected static ?string $pollingInterval = '300s'; // 5 minutes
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
        $cacheKey = "tenant_stats_overview:" . tenant()->id . ":" . $user->type;
        
        return Cache::remember($cacheKey, 300, function () use ($user) {
            return match ($user->type) {
                UserType::STUDENT->value => $this->getStudentStats(),
                UserType::INSTRUCTOR->value => $this->getInstructorStats(),
                UserType::MODERATOR->value => $this->getModeratorStats(),
                default => [],
            };
        });
    }

    private function getStudentStats(): array
    {
        $userId = auth()->id();
        
        // Mock data - in real implementation, query actual database
        $totalCourses = 5;
        $completedCourses = 3;
        $totalExams = 12;
        $passedExams = 10;
        
        $completionRate = $totalCourses > 0 ? round(($completedCourses / $totalCourses) * 100) : 0;
        $passRate = $totalExams > 0 ? round(($passedExams / $totalExams) * 100) : 0;
        
        return [
            Stat::make(__('dashboard.stats.enrolled_courses'), $totalCourses)
                ->description(__('dashboard.stats.completed_courses', ['count' => $completedCourses]))
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('primary'),

            Stat::make(__('dashboard.stats.completion_rate'), $completionRate . '%')
                ->description($completionRate >= 70 ? __('dashboard.stats.good_progress') : __('dashboard.stats.needs_improvement'))
                ->descriptionIcon($completionRate >= 70 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($completionRate >= 70 ? 'success' : 'warning'),

            Stat::make(__('dashboard.stats.exam_pass_rate'), $passRate . '%')
                ->description(__('dashboard.stats.exams_passed', ['passed' => $passedExams, 'total' => $totalExams]))
                ->descriptionIcon('heroicon-m-check-circle')
                ->color($passRate >= 80 ? 'success' : ($passRate >= 60 ? 'warning' : 'danger')),

            Stat::make(__('dashboard.stats.study_time'), '24 ' . __('dashboard.stats.hours_this_week'))
                ->description(__('dashboard.stats.study_time_desc'))
                ->descriptionIcon('heroicon-m-clock')
                ->color('info'),
        ];
    }

    private function getInstructorStats(): array
    {
        $userId = auth()->id();
        
        // Mock data - in real implementation, query actual database
        $totalCourses = 4;
        $totalStudents = 120;
        $totalExams = 8;
        $pendingGrading = 15;
        
        return [
            Stat::make(__('dashboard.stats.teaching_courses'), $totalCourses)
                ->description(__('dashboard.stats.active_courses'))
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('primary'),

            Stat::make(__('dashboard.stats.total_students'), $totalStudents)
                ->description(__('dashboard.stats.across_all_courses'))
                ->descriptionIcon('heroicon-m-users')
                ->color('success'),

            Stat::make(__('dashboard.stats.pending_grading'), $pendingGrading)
                ->description(__('dashboard.stats.awaiting_review'))
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color($pendingGrading > 20 ? 'danger' : ($pendingGrading > 10 ? 'warning' : 'info')),

            Stat::make(__('dashboard.stats.created_exams'), $totalExams)
                ->description(__('dashboard.stats.this_semester'))
                ->descriptionIcon('heroicon-m-document-plus')
                ->color('info'),
        ];
    }

    private function getModeratorStats(): array
    {
        // Get actual database counts for moderator
        $totalUsers = DB::table('users')->count();
        $totalCourses = $this->getCoursesCount();
        $totalExams = $this->getExamsCount();
        $activeUsers = DB::table('users')
            ->where('updated_at', '>=', now()->subDays(7))
            ->count();
        
        return [
            Stat::make(__('dashboard.stats.total_users'), $totalUsers)
                ->description(__('dashboard.stats.registered_users'))
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),

            Stat::make(__('dashboard.stats.active_users'), $activeUsers)
                ->description(__('dashboard.stats.last_7_days'))
                ->descriptionIcon('heroicon-m-user-circle')
                ->color('success'),

            Stat::make(__('dashboard.stats.total_courses'), $totalCourses)
                ->description(__('dashboard.stats.available_courses'))
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('info'),

            Stat::make(__('dashboard.stats.total_exams'), $totalExams)
                ->description(__('dashboard.stats.created_exams_desc'))
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('warning'),
        ];
    }

    private function getCoursesCount(): int
    {
        try {
            // Try to get courses count from the courses table
            if (DB::getSchemaBuilder()->hasTable('courses')) {
                return DB::table('courses')->count();
            }
        } catch (\Exception $e) {
            // Table doesn't exist or other error
        }
        
        return 25; // Default fallback
    }

    private function getExamsCount(): int
    {
        try {
            // Try to get exams count from online_exams table
            if (DB::getSchemaBuilder()->hasTable('online_exams')) {
                return DB::table('online_exams')->count();
            }
        } catch (\Exception $e) {
            // Table doesn't exist or other error
        }
        
        return 12; // Default fallback
    }

    public static function canView(): bool
    {
        return auth()->check();
    }

    public function getHeading(): ?string
    {
        $user = auth()->user();
        return match ($user->type) {
            UserType::STUDENT->value => __('dashboard.my_learning_stats'),
            UserType::INSTRUCTOR->value => __('dashboard.my_teaching_stats'),
            UserType::MODERATOR->value => __('dashboard.system_statistics'),
            default => __('dashboard.overview_statistics'),
        };
    }
}
