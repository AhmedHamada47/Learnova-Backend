<?php

namespace App\Filament\Tenant\Widgets;

use Filament\Widgets\Widget;
use App\Enums\UserType;

class QuickActionsWidget extends Widget
{
    protected static string $view = 'filament.tenant.widgets.quick-actions-widget';
    protected static ?int $sort = -5;
    protected static bool $isLazy = false;
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 2,
        'lg' => 2,
        'xl' => 2
    ];

    public function getViewData(): array
    {
        $user = auth()->user();
        $actions = $this->getQuickActions($user->type);
        
        return [
            'actions' => $actions,
            'userType' => $user->type,
        ];
    }

    private function getQuickActions(string $userType): array
    {
        return match ($userType) {
            UserType::STUDENT->value => [
                [
                    'label' => __('dashboard.actions.view_courses'),
                    'icon' => 'heroicon-o-academic-cap',
                    'url' => $this->safeRoute('filament.tenant.resources.education.course-resource.index'),
                    'color' => 'primary',
                ],
                [
                    'label' => __('dashboard.actions.take_exam'),
                    'icon' => 'heroicon-o-clipboard-document-check',
                    'url' => $this->safeRoute('filament.tenant.resources.online-exam.online-exam-resource.index'),
                    'color' => 'success',
                ],
                [
                    'label' => __('dashboard.actions.study_materials'),
                    'icon' => 'heroicon-o-document-text',
                    'url' => $this->safeRoute('filament.tenant.resources.education.course-material-resource.index'),
                    'color' => 'info',
                ],
                [
                    'label' => __('dashboard.actions.course_ideas'),
                    'icon' => 'heroicon-o-light-bulb',
                    'url' => $this->safeRoute('filament.tenant.resources.education.course-idea-resource.index'),
                    'color' => 'warning',
                ],
            ],
            UserType::INSTRUCTOR->value => [
                [
                    'label' => __('dashboard.actions.my_courses'),
                    'icon' => 'heroicon-o-academic-cap',
                    'url' => $this->safeRoute('filament.tenant.resources.education.teacher-course-resource.index'),
                    'color' => 'primary',
                ],
                [
                    'label' => __('dashboard.actions.create_exam'),
                    'icon' => 'heroicon-o-plus-circle',
                    'url' => $this->safeRoute('filament.tenant.resources.online-exam.online-exam-resource.create'),
                    'color' => 'success',
                ],
                [
                    'label' => __('dashboard.actions.manage_materials'),
                    'icon' => 'heroicon-o-document-plus',
                    'url' => $this->safeRoute('filament.tenant.resources.education.course-material-resource.index'),
                    'color' => 'warning',
                ],
                [
                    'label' => __('dashboard.actions.my_students'),
                    'icon' => 'heroicon-o-users',
                    'url' => $this->safeRoute('filament.tenant.resources.users.student-resource.index'),
                    'color' => 'info',
                ],
            ],
            UserType::MODERATOR->value => [
                [
                    'label' => __('dashboard.actions.manage_users'),
                    'icon' => 'heroicon-o-users',
                    'url' => $this->safeRoute('filament.tenant.resources.users.student-resource.index'),
                    'color' => 'primary',
                ],
                [
                    'label' => __('dashboard.actions.manage_courses'),
                    'icon' => 'heroicon-o-cog-6-tooth',
                    'url' => $this->safeRoute('filament.tenant.resources.education.course-resource.index'),
                    'color' => 'success',
                ],
                [
                    'label' => __('dashboard.actions.manage_exams'),
                    'icon' => 'heroicon-o-clipboard-document-list',
                    'url' => $this->safeRoute('filament.tenant.resources.online-exam.online-exam-resource.index'),
                    'color' => 'warning',
                ],
                [
                    'label' => __('dashboard.actions.system_overview'),
                    'icon' => 'heroicon-o-chart-bar',
                    'url' => $this->safeRoute('filament.tenant.pages.dashboard'),
                    'color' => 'info',
                ],
            ],
            default => [],
        };
    }

    /**
     * Safely generate route URL or return # if route doesn't exist
     */
    private function safeRoute(string $routeName): string
    {
        try {
            if (\Illuminate\Support\Facades\Route::has($routeName)) {
                return route($routeName);
            }
        } catch (\Exception $e) {
            // Route doesn't exist or has issues
        }
        
        return '#';
    }

    public static function canView(): bool
    {
        return auth()->check();
    }
}
