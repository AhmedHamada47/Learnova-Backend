@php
    $data = $this->getViewData();
    $activities = $data['activities'];
    $userType = $data['userType'];
    $hasActivities = $data['hasActivities'];
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                    {{ __('dashboard.recent_activities') }}
                </h3>
                <x-heroicon-o-clock class="w-5 h-5 text-gray-400" />
            </div>

            @if(!$hasActivities)
                <div class="text-center py-8">
                    <x-heroicon-o-inbox class="w-12 h-12 mx-auto text-gray-400 mb-4" />
                    <p class="text-gray-500 dark:text-gray-400">
                        {{ __('dashboard.no_recent_activities') }}
                    </p>
                </div>
            @else
                <div class="space-y-4 max-h-96 overflow-y-auto">
                    @foreach($activities as $activity)
                        <div class="flex items-start space-x-3 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 flex items-center justify-center rounded-full bg-{{ $activity['color'] }}-100 dark:bg-{{ $activity['color'] }}-900">
                                    @svg($activity['icon'], 'w-4 h-4 text-'.$activity['color'].'-600 dark:text-'.$activity['color'].'-400')
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-sm font-medium text-gray-900 dark:text-white">
                                    {{ $activity['title'] }}
                                </h4>
                                <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                                    {{ $activity['description'] }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                    {{ $activity['time']->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if(count($activities) >= 4)
                    <div class="mt-4 text-center">
                        <button class="text-sm text-primary-600 dark:text-primary-400 hover:text-primary-800 dark:hover:text-primary-200 font-medium">
                            {{ __('dashboard.view_all_activities') }}
                        </button>
                    </div>
                @endif
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
