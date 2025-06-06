@php
    $data = $this->getViewData();
    $user = $data['user'];
    $tenant = $data['tenant'];
    $welcomeMessage = $data['welcomeMessage'];
    $quickStats = $data['quickStats'];
    $userType = $data['userType'];
    $currentTime = $data['currentTime'];
    $currentDate = $data['currentDate'];
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        <div class="p-6 bg-gradient-to-r from-primary-50 to-primary-100 dark:from-primary-900 dark:to-primary-800 rounded-lg">
            <div class="flex flex-col space-y-4 md:flex-row md:space-y-0 md:space-x-6 md:items-center">
                <!-- Welcome Message -->
                <div class="flex-1">
                    <div class="flex items-center space-x-3">
                        <div class="avatar-container welcome-widget-avatar" style="margin-right: 5px;margin-left: 5px">
                            <div class="w-full h-full bg-primary-500 rounded-full flex items-center justify-center overflow-hidden" >
                                @if($user->avatar && $user->avatar !== 'images/avatar.png')
                                    <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="w-full h-full rounded-full object-cover" style="max-width: 50px; max-height: 50px;">
                                @else
                                    <div class="w-full h-full bg-gradient-to-br from-primary-400 to-primary-600 rounded-full flex items-center justify-center text-white font-bold" style="font-size: 16px;">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-900 dark:text-white">
                                {{ $welcomeMessage }}
                            </h2>
                            <p class="text-sm text-gray-600 dark:text-gray-300">
                                {{ $user->name }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ now()->format('l, F j, Y') }} • {{ $currentTime }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                @if(!empty($quickStats))
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
                        @foreach($quickStats as $key => $value)
                            <div class="text-center">
                                <div class="text-2xl font-bold text-primary-600 dark:text-primary-400">
                                    @if(is_numeric($value))
                                        {{ number_format($value) }}
                                    @else
                                        {{ $value }}
                                    @endif
                                </div>
                                <div class="text-xs text-gray-600 dark:text-gray-400 uppercase tracking-wide">
                                    {{ __('dashboard.stats.' . $key) }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
