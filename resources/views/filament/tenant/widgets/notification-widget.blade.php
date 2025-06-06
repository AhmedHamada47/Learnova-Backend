@php
    $data = $this->getViewData();
    $notifications = $data['notifications'];
    $announcements = $data['announcements'];
    $hasNotifications = $data['hasNotifications'];
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    {{ __('dashboard.notifications_announcements') }}
                </h3>
                @if($hasNotifications)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                        {{ count($notifications) + count($announcements) }}
                    </span>
                @endif
            </div>

            @if(!$hasNotifications)
                <div class="text-center py-8">
                    <x-heroicon-o-bell-slash class="w-12 h-12 mx-auto text-gray-400 mb-4" />
                    <p class="text-gray-500 dark:text-gray-400">
                        {{ __('dashboard.no_notifications') }}
                    </p>
                </div>
            @else
                <div class="space-y-4 max-h-96 overflow-y-auto">
                    <!-- Notifications -->
                    @foreach($notifications as $notification)
                        <div class="flex items-start space-x-3 p-3 bg-{{ $notification['type'] }}-50 dark:bg-{{ $notification['type'] }}-900/20 rounded-lg border border-{{ $notification['type'] }}-200 dark:border-{{ $notification['type'] }}-800">
                            <div class="flex-shrink-0">
                                @svg($notification['icon'], 'w-5 h-5 text-'.$notification['type'].'-600 dark:text-'.$notification['type'].'-400')
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $notification['title'] }}
                                </h4>
                                <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                                    {{ $notification['message'] }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                    {{ $notification['created_at']->diffForHumans() }}
                                </p>
                            </div>
                            @if(!$notification['is_read'])
                                <button 
                                    wire:click="markAsRead({{ $notification['id'] }})"
                                    class="flex-shrink-0 text-xs text-{{ $notification['type'] }}-600 dark:text-{{ $notification['type'] }}-400 hover:text-{{ $notification['type'] }}-800 dark:hover:text-{{ $notification['type'] }}-200"
                                >
                                    {{ __('dashboard.mark_read') }}
                                </button>
                            @endif
                        </div>
                    @endforeach

                    <!-- Announcements -->
                    @foreach($announcements as $announcement)
                        <div class="flex items-start space-x-3 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                            <div class="flex-shrink-0">
                                <x-heroicon-o-megaphone class="w-5 h-5 text-blue-600 dark:text-blue-400" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center space-x-2">
                                    <h4 class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $announcement['title'] }}
                                    </h4>
                                    @if($announcement['priority'] === 'high')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                            {{ __('dashboard.high_priority') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                                    {{ $announcement['content'] }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                    {{ __('dashboard.valid_until') }}: {{ $announcement['end_date']->format('M j, Y') }}
                                </p>
                            </div>
                            <button 
                                wire:click="dismissAnnouncement({{ $announcement['id'] }})"
                                class="flex-shrink-0 text-xs text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                            >
                                <x-heroicon-o-x-mark class="w-4 h-4" />
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
