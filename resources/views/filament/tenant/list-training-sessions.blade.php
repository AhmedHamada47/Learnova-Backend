<x-filament-panels::page>
    <div class="space-y-6">
        @if($trainingSessions->isEmpty())
            <div class="text-center py-12">
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-8">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                    </svg>
                    <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('ai-training.messages.no_sessions') }}
                    </h3>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('ai-training.messages.no_sessions_description') }}
                    </p>
                </div>
            </div>
        @else
            <div class="grid gap-4">
                @foreach($trainingSessions as $session)
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="flex-shrink-0">
                                    @php
                                        $statusColor = match($session['status']) {
                                            'completed' => 'text-green-500',
                                            'running' => 'text-yellow-500',
                                            'failed' => 'text-red-500',
                                            default => 'text-gray-500'
                                        };
                                        $statusIcon = match($session['status']) {
                                            'completed' => 'heroicon-s-check-circle',
                                            'running' => 'heroicon-s-clock',
                                            'failed' => 'heroicon-s-x-circle',
                                            default => 'heroicon-s-minus-circle'
                                        };
                                    @endphp
                                    <x-heroicon-s-check-circle :class="$statusColor . ' h-8 w-8'" />
                                </div>
                                <div>
                                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                                        {{ $session['training_id'] }}
                                    </h3>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ __('ai-training.model_types.' . $session['model_type']) }}
                                    </p>
                                </div>
                            </div>
                            
                            <div class="flex items-center space-x-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ 
                                    $session['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                    ($session['status'] === 'running' ? 'bg-yellow-100 text-yellow-800' : 
                                    ($session['status'] === 'failed' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800'))
                                }}">
                                    {{ __('ai-training.status.' . $session['status']) }}
                                </span>
                                
                                @if(isset($session['accuracy_score']))
                                    <span class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                        {{ number_format($session['accuracy_score'] * 100, 1) }}% accuracy
                                    </span>
                                @endif
                            </div>
                        </div>
                        
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                    {{ __('ai-training.labels.data_points') }}
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                    {{ number_format($session['data_points_used'] ?? 0) }}
                                </dd>
                            </div>
                            
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                    {{ __('ai-training.labels.started_at') }}
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                    {{ $session['started_at'] ? \Carbon\Carbon::parse($session['started_at'])->diffForHumans() : '--' }}
                                </dd>
                            </div>
                            
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                    {{ __('ai-training.labels.priority') }}
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                    {{ __('ai-training.priority.' . ($session['priority'] ?? 'normal')) }}
                                </dd>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
