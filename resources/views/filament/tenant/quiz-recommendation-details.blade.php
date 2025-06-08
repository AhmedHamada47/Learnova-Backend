<div class="space-y-6">
    {{-- Basic Information --}}
    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
        <h4 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-3">
            {{ __('ai-quiz.details.basic_information') }}
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('ai-quiz.details.recommendation_id') }}
                </label>
                <p class="mt-1 text-sm text-gray-900 dark:text-gray-100 font-mono">
                    {{ $recommendation['recommendation_id'] }}
                </p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('ai-quiz.details.student') }}
                </label>
                <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                    {{ $recommendation['student_name'] }}
                </p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('ai-quiz.details.course') }}
                </label>
                <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                    {{ $recommendation['course_name'] }}
                </p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('ai-quiz.details.created_at') }}
                </label>
                <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                    {{ \Carbon\Carbon::parse($recommendation['created_at'])->format('Y-m-d H:i:s') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Recommendation Configuration --}}
    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
        <h4 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-3">
            {{ __('ai-quiz.details.configuration') }}
        </h4>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('ai-quiz.details.question_count') }}
                </label>
                <div class="mt-1 flex items-center">
                    <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                        {{ $recommendation['question_count'] }} {{ __('ai-quiz.details.questions') }}
                    </span>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('ai-quiz.details.difficulty') }}
                </label>
                <div class="mt-1 flex items-center">
                    @php
                        $difficulty = $recommendation['difficulty_level'] ?? 'mixed';
                        $colorClass = match($difficulty) {
                            'easy' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                            'medium' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
                            'hard' => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
                            default => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200'
                        };
                    @endphp
                    <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full {{ $colorClass }}">
                        {{ __('ai-quiz.difficulty.' . $difficulty) }}
                    </span>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('ai-quiz.details.purpose') }}
                </label>
                <div class="mt-1 flex items-center">
                    @php
                        $purpose = $recommendation['purpose'] ?? 'practice';
                        $purposeColorClass = match($purpose) {
                            'practice' => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
                            'assessment' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                            'review' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
                            'challenge' => 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
                            default => 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200'
                        };
                    @endphp
                    <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full {{ $purposeColorClass }}">
                        {{ __('ai-quiz.purpose.' . $purpose) }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Performance Metrics --}}
    @if ($recommendation['completed_at'] ?? false)
        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
            <h4 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-3">
                {{ __('ai-quiz.details.performance') }}
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ __('ai-quiz.details.completion_status') }}
                    </label>
                    <div class="mt-1 flex items-center">
                        <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                            <x-heroicon-m-check-circle class="w-3 h-3 mr-1" />
                            {{ __('ai-quiz.status.completed') }}
                        </span>
                    </div>
                </div>
                @if (isset($recommendation['accuracy_score']))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('ai-quiz.details.accuracy_score') }}
                        </label>
                        <div class="mt-1 flex items-center">
                            @php
                                $accuracy = $recommendation['accuracy_score'];
                                $accuracyColorClass = match(true) {
                                    $accuracy >= 0.8 => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                                    $accuracy >= 0.6 => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
                                    default => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200'
                                };
                            @endphp
                            <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full {{ $accuracyColorClass }}">
                                {{ number_format($accuracy * 100, 1) }}%
                            </span>
                        </div>
                    </div>
                @endif
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ __('ai-quiz.details.completed_at') }}
                    </label>
                    <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                        {{ \Carbon\Carbon::parse($recommendation['completed_at'])->format('Y-m-d H:i:s') }}
                    </p>
                </div>
            </div>
        </div>
    @else
        <div class="bg-yellow-50 dark:bg-yellow-900 rounded-lg p-4">
            <div class="flex items-center">
                <x-heroicon-m-clock class="h-5 w-5 text-yellow-400 mr-2" />
                <span class="text-sm font-medium text-yellow-800 dark:text-yellow-200">
                    {{ __('ai-quiz.details.pending_completion') }}
                </span>
            </div>
        </div>
    @endif

    {{-- AI Reasoning --}}
    @if (isset($recommendation['reasoning']) && $recommendation['reasoning'])
        <div class="bg-blue-50 dark:bg-blue-900 rounded-lg p-4">
            <h4 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-3">
                {{ __('ai-quiz.details.ai_reasoning') }}
            </h4>
            <p class="text-sm text-gray-700 dark:text-gray-300">
                {{ $recommendation['reasoning'] }}
            </p>
        </div>
    @endif

    {{-- Student Profile Context --}}
    @if (isset($recommendation['student_profile']) && $recommendation['student_profile'])
        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
            <h4 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-3">
                {{ __('ai-quiz.details.student_context') }}
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @if (isset($recommendation['student_profile']['performance_level']))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('ai-quiz.details.performance_level') }}
                        </label>
                        <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                            {{ $recommendation['student_profile']['performance_level'] }}
                        </p>
                    </div>
                @endif
                @if (isset($recommendation['student_profile']['weak_areas']))
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('ai-quiz.details.targeted_areas') }}
                        </label>
                        <div class="mt-1 flex flex-wrap gap-1">
                            @foreach ($recommendation['student_profile']['weak_areas'] as $area)
                                <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                    {{ $area }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Recommendation Metadata --}}
    @if (isset($recommendation['metadata']) && $recommendation['metadata'])
        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
            <h4 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-3">
                {{ __('ai-quiz.details.technical_details') }}
            </h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                @foreach ($recommendation['metadata'] as $key => $value)
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ ucfirst(str_replace('_', ' ', $key)) }}
                        </label>
                        <p class="mt-1 text-sm text-gray-900 dark:text-gray-100 font-mono">
                            {{ is_array($value) ? json_encode($value) : $value }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Actions --}}
    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
        <h4 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-3">
            {{ __('ai-quiz.details.quick_actions') }}
        </h4>
        <div class="flex space-x-3">
            @if (!($recommendation['completed_at'] ?? false))
                <button type="button" 
                        class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                        onclick="alert('{{ __('ai-quiz.details.remind_student') }}')">
                    <x-heroicon-m-bell class="w-4 h-4 mr-2" />
                    {{ __('ai-quiz.actions.remind_student') }}
                </button>
            @endif
            
            <button type="button" 
                    class="inline-flex items-center px-3 py-2 border border-gray-300 text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 dark:bg-gray-600 dark:text-gray-200 dark:border-gray-500 dark:hover:bg-gray-700"
                    onclick="navigator.clipboard.writeText('{{ $recommendation['recommendation_id'] }}').then(() => alert('{{ __('ai-quiz.details.copied_to_clipboard') }}'))">
                <x-heroicon-m-clipboard-document class="w-4 h-4 mr-2" />
                {{ __('ai-quiz.actions.copy_id') }}
            </button>
        </div>
    </div>
</div>