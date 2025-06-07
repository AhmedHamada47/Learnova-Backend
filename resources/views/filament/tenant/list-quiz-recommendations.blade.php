<x-filament-panels::page>
    <div class="space-y-6">
        @if($quizRecommendations->isEmpty())
            <div class="text-center py-12">
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-8">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('ai-quiz.messages.no_recommendations') }}
                    </h3>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('ai-quiz.messages.no_recommendations_description') }}
                    </p>
                </div>
            </div>
        @else
            <div class="grid gap-4">
                @foreach($quizRecommendations as $recommendation)
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="flex-shrink-0">
                                    @php
                                        $purposeColor = match($recommendation['purpose']) {
                                            'practice' => 'text-blue-500',
                                            'assessment' => 'text-green-500',
                                            'review' => 'text-yellow-500',
                                            'challenge' => 'text-purple-500',
                                            default => 'text-gray-500'
                                        };
                                    @endphp
                                    <x-heroicon-s-academic-cap :class="$purposeColor . ' h-8 w-8'" />
                                </div>
                                <div>
                                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                                        {{ $recommendation['student_name'] }}
                                    </h3>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ $recommendation['course_name'] }}
                                    </p>
                                </div>
                            </div>
                            
                            <div class="flex items-center space-x-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ 
                                    $recommendation['completed_at'] ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'
                                }}">
                                    {{ $recommendation['completed_at'] ? __('ai-quiz.status.completed') : __('ai-quiz.status.pending') }}
                                </span>
                                
                                @if(isset($recommendation['accuracy_score']))
                                    <span class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                        {{ number_format($recommendation['accuracy_score'] * 100, 1) }}% accuracy
                                    </span>
                                @endif
                            </div>
                        </div>
                        
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-4 gap-4">
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                    {{ __('ai-quiz.labels.recommendation_id') }}
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100 font-mono">
                                    {{ $recommendation['recommendation_id'] }}
                                </dd>
                            </div>
                            
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                    {{ __('ai-quiz.labels.questions') }}
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                    {{ $recommendation['question_count'] }} {{ __('ai-quiz.labels.questions_count') }}
                                </dd>
                            </div>
                            
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                    {{ __('ai-quiz.labels.difficulty') }}
                                </dt>
                                <dd class="mt-1">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ 
                                        $recommendation['difficulty_level'] === 'easy' ? 'bg-green-100 text-green-800' : 
                                        ($recommendation['difficulty_level'] === 'medium' ? 'bg-yellow-100 text-yellow-800' : 
                                        ($recommendation['difficulty_level'] === 'hard' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800'))
                                    }}">
                                        {{ __('ai-quiz.difficulty.' . $recommendation['difficulty_level']) }}
                                    </span>
                                </dd>
                            </div>
                            
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                    {{ __('ai-quiz.labels.purpose') }}
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                    {{ __('ai-quiz.purpose.' . $recommendation['purpose']) }}
                                </dd>
                            </div>
                        </div>
                        
                        @if(!empty($recommendation['focus_areas']))
                            <div class="mt-4">
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">
                                    {{ __('ai-quiz.labels.focus_areas') }}
                                </dt>
                                <dd class="flex flex-wrap gap-2">
                                    @foreach($recommendation['focus_areas'] as $focusArea)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                            {{ $focusArea }}
                                        </span>
                                    @endforeach
                                </dd>
                            </div>
                        @endif
                        
                        @if(!empty($recommendation['reasoning']))
                            <div class="mt-4">
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">
                                    {{ __('ai-quiz.labels.reasoning') }}
                                </dt>
                                <dd class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-700 rounded-md p-3">
                                    {{ $recommendation['reasoning'] }}
                                </dd>
                            </div>
                        @endif
                        
                        <div class="mt-4 flex justify-between items-center text-sm text-gray-500 dark:text-gray-400">
                            <span>
                                {{ __('ai-quiz.labels.created') }}: {{ \Carbon\Carbon::parse($recommendation['created_at'])->diffForHumans() }}
                            </span>
                            @if($recommendation['completed_at'])
                                <span>
                                    {{ __('ai-quiz.labels.completed') }}: {{ \Carbon\Carbon::parse($recommendation['completed_at'])->diffForHumans() }}
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
