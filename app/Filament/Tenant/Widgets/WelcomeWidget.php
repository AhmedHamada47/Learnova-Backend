<?php

namespace App\Filament\Tenant\Widgets;

use Filament\Widgets\Widget;
use App\Enums\UserType;

class WelcomeWidget extends Widget
{
    protected static string $view = 'filament.tenant.widgets.welcome-widget';
    protected static ?int $sort = -10;
    protected static bool $isLazy = false;
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 'full',
        'lg' => 'full',
        'xl' => 'full'
    ];

    public function getViewData(): array
    {
        $user = auth()->user();
        $tenant = tenant();
        
        $welcomeMessage = $this->getWelcomeMessage($user->type);
        $quickStats = $this->getQuickStats($user);
        
        return [
            'user' => $user,
            'tenant' => $tenant,
            'welcomeMessage' => $welcomeMessage,
            'quickStats' => $quickStats,
            'userType' => $user->type,
            'currentTime' => now()->format('H:i'),
            'currentDate' => now()->format('Y-m-d'),
        ];
    }

    private function getWelcomeMessage(string $userType): string
    {
        return match ($userType) {
            UserType::STUDENT->value => __('dashboard.welcome_student'),
            UserType::INSTRUCTOR->value => __('dashboard.welcome_instructor'),
            UserType::MODERATOR->value => __('dashboard.welcome_moderator'),
            default => __('dashboard.welcome_default'),
        };
    }

    private function getQuickStats(object $user): array
    {
        return match ($user->type) {
            UserType::STUDENT->value => [
                'courses_enrolled' => $this->getStudentCoursesCount($user->id),
                'assignments_pending' => $this->getStudentPendingAssignments($user->id),
                'recent_performance' => $this->getStudentRecentPerformance($user->id),
            ],
            UserType::INSTRUCTOR->value => [
                'courses_teaching' => $this->getInstructorCoursesCount($user->id),
                'students_count' => $this->getInstructorStudentsCount($user->id),
                'pending_reviews' => $this->getInstructorPendingReviews($user->id),
            ],
            UserType::MODERATOR->value => [
                'total_users' => $this->getTotalUsers(),
                'active_courses' => $this->getActiveCourses(),
                'pending_approvals' => $this->getPendingApprovals(),
            ],
            default => [],
        };
    }

    private function getStudentCoursesCount(int $studentId): int
    {
        // This would typically query the student's enrolled courses
        // For now, return a mock value
        return 5;
    }

    private function getStudentPendingAssignments(int $studentId): int
    {
        // Query pending assignments for the student
        return 3;
    }

    private function getStudentRecentPerformance(int $studentId): float
    {
        // Get recent performance percentage
        return 85.5;
    }

    private function getInstructorCoursesCount(int $instructorId): int
    {
        // Query courses taught by instructor
        return 4;
    }

    private function getInstructorStudentsCount(int $instructorId): int
    {
        // Query total students taught by instructor
        return 120;
    }

    private function getInstructorPendingReviews(int $instructorId): int
    {
        // Query pending reviews/grading
        return 15;
    }

    private function getTotalUsers(): int
    {
        return \App\Models\Tenant\Users\User::count();
    }

    private function getActiveCourses(): int
    {
        // Query active courses
        return 25;
    }

    private function getPendingApprovals(): int
    {
        // Query pending approvals
        return 7;
    }

    public static function canView(): bool
    {
        return auth()->check();
    }
}
