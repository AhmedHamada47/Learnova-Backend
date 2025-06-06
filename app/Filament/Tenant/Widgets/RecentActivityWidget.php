<?php

namespace App\Filament\Tenant\Widgets;

use Filament\Widgets\Widget;
use App\Enums\UserType;
use Illuminate\Support\Facades\Cache;

class RecentActivityWidget extends Widget
{
    protected static string $view = 'filament.tenant.widgets.recent-activity-widget';
    protected static ?int $sort = 0;
    protected static bool $isLazy = false;
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 1,
        'lg' => 1,
        'xl' => 1
    ];

    public function getViewData(): array
    {
        $user = auth()->user();
        $activities = $this->getRecentActivities($user);
        
        return [
            'activities' => $activities,
            'userType' => $user->type,
            'hasActivities' => !empty($activities),
        ];
    }

    private function getRecentActivities(object $user): array
    {
        $cacheKey = "recent_activities:{$user->id}:" . tenant()->id;
        
        return Cache::remember($cacheKey, 300, function () use ($user) {
            return match ($user->type) {
                UserType::STUDENT->value => $this->getStudentActivities($user->id),
                UserType::INSTRUCTOR->value => $this->getInstructorActivities($user->id),
                UserType::MODERATOR->value => $this->getModeratorActivities($user->id),
                default => [],
            };
        });
    }

    private function getStudentActivities(int $studentId): array
    {
        // In a real implementation, this would query actual activity logs
        return [
            [
                'id' => 1,
                'type' => 'quiz_completed',
                'title' => __('dashboard.activities.completed_quiz'),
                'description' => __('dashboard.activities.mathematics_quiz_score', ['score' => 85]),
                'icon' => 'heroicon-o-clipboard-document-check',
                'color' => 'success',
                'time' => now()->subHours(2),
            ],
            [
                'id' => 2,
                'type' => 'course_progress',
                'title' => __('dashboard.activities.course_progress'),
                'description' => __('dashboard.activities.physics_progress', ['percent' => 75]),
                'icon' => 'heroicon-o-academic-cap',
                'color' => 'info',
                'time' => now()->subHours(5),
            ],
            [
                'id' => 3,
                'type' => 'assignment_submitted',
                'title' => __('dashboard.activities.assignment_submitted'),
                'description' => __('dashboard.activities.chemistry_assignment'),
                'icon' => 'heroicon-o-document-text',
                'color' => 'warning',
                'time' => now()->subDay(),
            ],
            [
                'id' => 4,
                'type' => 'achievement',
                'title' => __('dashboard.activities.achievement_unlocked'),
                'description' => __('dashboard.activities.study_streak_achievement'),
                'icon' => 'heroicon-o-trophy',
                'color' => 'primary',
                'time' => now()->subDays(2),
            ],
        ];
    }

    private function getInstructorActivities(int $instructorId): array
    {
        return [
            [
                'id' => 1,
                'type' => 'quiz_graded',
                'title' => __('dashboard.activities.quiz_graded'),
                'description' => __('dashboard.activities.graded_submissions', ['count' => 15]),
                'icon' => 'heroicon-o-pencil-square',
                'color' => 'success',
                'time' => now()->subHour(),
            ],
            [
                'id' => 2,
                'type' => 'course_updated',
                'title' => __('dashboard.activities.course_updated'),
                'description' => __('dashboard.activities.added_new_material'),
                'icon' => 'heroicon-o-plus-circle',
                'color' => 'info',
                'time' => now()->subHours(3),
            ],
            [
                'id' => 3,
                'type' => 'student_question',
                'title' => __('dashboard.activities.student_question'),
                'description' => __('dashboard.activities.new_questions', ['count' => 3]),
                'icon' => 'heroicon-o-question-mark-circle',
                'color' => 'warning',
                'time' => now()->subHours(6),
            ],
        ];
    }

    private function getModeratorActivities(int $moderatorId): array
    {
        return [
            [
                'id' => 1,
                'type' => 'user_registered',
                'title' => __('dashboard.activities.new_users'),
                'description' => __('dashboard.activities.users_registered', ['count' => 5]),
                'icon' => 'heroicon-o-user-plus',
                'color' => 'success',
                'time' => now()->subHours(2),
            ],
            [
                'id' => 2,
                'type' => 'content_approved',
                'title' => __('dashboard.activities.content_approved'),
                'description' => __('dashboard.activities.approved_courses', ['count' => 2]),
                'icon' => 'heroicon-o-check-circle',
                'color' => 'info',
                'time' => now()->subHours(4),
            ],
            [
                'id' => 3,
                'type' => 'system_backup',
                'title' => __('dashboard.activities.system_backup'),
                'description' => __('dashboard.activities.backup_completed'),
                'icon' => 'heroicon-o-server',
                'color' => 'primary',
                'time' => now()->subHours(8),
            ],
        ];
    }

    public static function canView(): bool
    {
        return auth()->check();
    }
}
