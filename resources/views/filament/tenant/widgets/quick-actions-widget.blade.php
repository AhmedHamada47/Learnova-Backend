@php
    $data = $this->getViewData();
    $actions = $data['actions'];
    $userType = $data['userType'];
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                {{ __('dashboard.quick_actions') }}
            </h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($actions as $action)
                    <a 
                        href="{{ $action['url'] }}" 
                        class="group flex flex-col items-center p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 hover:border-{{ $action['color'] }}-300 dark:hover:border-{{ $action['color'] }}-600 hover:shadow-md transition-all duration-200"
                    >
                        <div class="w-12 h-12 mb-3 flex items-center justify-center rounded-full bg-{{ $action['color'] }}-100 dark:bg-{{ $action['color'] }}-900 group-hover:bg-{{ $action['color'] }}-200 dark:group-hover:bg-{{ $action['color'] }}-800 transition-colors">
                            @svg($action['icon'], 'w-6 h-6 text-'.$action['color'].'-600 dark:text-'.$action['color'].'-400')
                        </div>
                        <span class="text-sm font-medium text-gray-900 dark:text-white text-center group-hover:text-{{ $action['color'] }}-600 dark:group-hover:text-{{ $action['color'] }}-400 transition-colors">
                            {{ $action['label'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
