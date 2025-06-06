<?php

namespace App\Filament\Tenant\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;

class NotificationWidget extends Widget
{
    protected static string $view = 'filament.tenant.widgets.notification-widget';
    protected static ?int $sort = 0;
    protected static bool $isLazy = false;
    protected int | string | array $columnSpan = [
        'default' => 'full',
        'md' => 2,
        'xl' => 1
    ];

    public function getViewData(): array
    {
        $notifications = $this->getSystemNotifications();
        $announcements = $this->getAnnouncements();
        
        return [
            'notifications' => $notifications,
            'announcements' => $announcements,
            'hasNotifications' => !empty($notifications) || !empty($announcements),
        ];
    }

    private function getSystemNotifications(): array
    {
        return Cache::remember('tenant:notifications:' . tenant()->id, 300, function () {
            // In a real implementation, this would query the notifications table
            return [
                [
                    'id' => 1,
                    'title' => __('dashboard.notifications.system_maintenance'),
                    'message' => __('dashboard.notifications.system_maintenance_desc'),
                    'type' => 'warning',
                    'icon' => 'heroicon-o-exclamation-triangle',
                    'created_at' => now()->subHours(2),
                    'is_read' => false,
                ],
                [
                    'id' => 2,
                    'title' => __('dashboard.notifications.new_features'),
                    'message' => __('dashboard.notifications.new_features_desc'),
                    'type' => 'info',
                    'icon' => 'heroicon-o-information-circle',
                    'created_at' => now()->subDays(1),
                    'is_read' => false,
                ],
            ];
        });
    }

    private function getAnnouncements(): array
    {
        return Cache::remember('tenant:announcements:' . tenant()->id, 600, function () {
            // In a real implementation, this would query the announcements table
            return [
                [
                    'id' => 1,
                    'title' => __('dashboard.announcements.welcome_new_semester'),
                    'content' => __('dashboard.announcements.welcome_new_semester_desc'),
                    'priority' => 'high',
                    'start_date' => now()->subDays(3),
                    'end_date' => now()->addDays(7),
                    'is_active' => true,
                ],
                [
                    'id' => 2,
                    'title' => __('dashboard.announcements.exam_schedule'),
                    'content' => __('dashboard.announcements.exam_schedule_desc'),
                    'priority' => 'medium',
                    'start_date' => now()->subDay(),
                    'end_date' => now()->addDays(14),
                    'is_active' => true,
                ],
            ];
        });
    }

    public function markAsRead(int $notificationId): void
    {
        // In a real implementation, this would update the notification in the database
        Cache::forget('tenant:notifications:' . tenant()->id);
        $this->dispatch('notification-read', notificationId: $notificationId);
    }

    public function dismissAnnouncement(int $announcementId): void
    {
        // In a real implementation, this would mark the announcement as dismissed for the user
        Cache::forget('tenant:announcements:' . tenant()->id);
        $this->dispatch('announcement-dismissed', announcementId: $announcementId);
    }

    public static function canView(): bool
    {
        return auth()->check();
    }
}
