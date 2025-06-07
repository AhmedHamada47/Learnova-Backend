<div class="space-y-4">
    @if (count($questions) > 0)
        <div class="bg-blue-50 dark:bg-blue-900 rounded-lg p-4 mb-6">
            <div class="flex items-center">
                <x-heroicon-m-information-circle class="h-5 w-5 text-blue-400 mr-2" />
                <span class="text-sm font-medium text-blue-800 dark:text-blue-200">
                    {{ __('ai-quiz.questions.total_questions', ['count' => count($questions)]) }}
                </span>
            </div>
        </div>

        @foreach ($questions as $index => $question)
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                {{-- Question Header --}}
                <div class="flex items-start justify-between mb-4">
                    <div class="flex items-center">
                        <span class="inline-flex items-center justify-center w-8 h-8 bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 rounded-full text-sm font-medium mr-3">
                            {{ $index + 1 }}
                        </span>
                        <div>
                            <h5 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                                {{ __('ai-quiz.questions.question') }} {{ $index + 1 }}
                            </h5>
                            @if (isset($question['course_idea']))
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    {{ __('ai-quiz.questions.topic') }}: {{ $question['course_idea'] }}
                                </p>
                            @endif
                        </div>
                    </div>
                    
                    {{-- Question Metadata --}}
                    <div class="flex items-center space-x-2">
                        @if (isset($question['difficulty']))
                            @php
                                $difficulty = strtolower($question['difficulty']);
                                $difficultyColorClass = match($difficulty) {
                                    'easy', '1' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                                    'medium', '2' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
                                    'hard', '3' => 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
                                    default => 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200'
                                };
                                $difficultyLabel = match($difficulty) {
                                    '1' => 'easy',
                                    '2' => 'medium', 
                                    '3' => 'hard',
                                    default => $difficulty
                                };
                            @endphp
                            <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full {{ $difficultyColorClass }}">
                                {{ __('ai-quiz.difficulty.' . $difficultyLabel) }}
                            </span>
                        @endif
                        
                        @if (isset($question['points']))
                            <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                {{ $question['points'] }} {{ __('ai-quiz.questions.points') }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Question Text --}}
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        {{ __('ai-quiz.questions.question_text') }}
                    </label>
                    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                        <p class="text-gray-900 dark:text-gray-100">
                            {{ $question['question_text'] ?? $question['text'] ?? __('ai-quiz.questions.no_text') }}
                        </p>
                    </div>
                </div>

                {{-- Answer Options (if available) --}}
                @if (isset($question['options']) && is_array($question['options']) && count($question['options']) > 0)
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            {{ __('ai-quiz.questions.answer_options') }}
                        </label>
                        <div class="space-y-2">
                            @foreach ($question['options'] as $optionIndex => $option)
                                @php
                                    $isCorrect = isset($question['correct_answer']) && 
                                                (($question['correct_answer'] == $optionIndex) || 
                                                 ($question['correct_answer'] == $option) ||
                                                 (isset($option['is_correct']) && $option['is_correct']));
                                    $optionText = is_array($option) ? ($option['text'] ?? $option['option'] ?? '') : $option;
                                @endphp
                                <div class="flex items-center p-3 border rounded-lg {{ $isCorrect ? 'border-green-300 bg-green-50 dark:border-green-700 dark:bg-green-900' : 'border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-700' }}">
                                    <span class="inline-flex items-center justify-center w-6 h-6 {{ $isCorrect ? 'bg-green-500 text-white' : 'bg-gray-400 text-white' }} rounded-full text-sm font-medium mr-3">
                                        {{ chr(65 + $optionIndex) }}
                                    </span>
                                    <span class="text-gray-900 dark:text-gray-100 flex-1">
                                        {{ $optionText }}
                                    </span>
                                    @if ($isCorrect)
                                        <x-heroicon-m-check-circle class="w-5 h-5 text-green-500 ml-2" />
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Correct Answer (if not multiple choice) --}}
                @if (isset($question['correct_answer']) && (!isset($question['options']) || empty($question['options'])))
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            {{ __('ai-quiz.questions.correct_answer') }}
                        </label>
                        <div class="bg-green-50 dark:bg-green-900 rounded-lg p-3">
                            <p class="text-green-800 dark:text-green-200">
                                {{ $question['correct_answer'] }}
                            </p>
                        </div>
                    </div>
                @endif

                {{-- Explanation (if available) --}}
                @if (isset($question['explanation']) && $question['explanation'])
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            {{ __('ai-quiz.questions.explanation') }}
                        </label>
                        <div class="bg-blue-50 dark:bg-blue-900 rounded-lg p-4">
                            <p class="text-blue-800 dark:text-blue-200">
                                {{ $question['explanation'] }}
                            </p>
                        </div>
                    </div>
                @endif

                {{-- Question Metadata --}}
                <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                        @if (isset($question['id']))
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('ai-quiz.questions.question_id') }}
                                </label>
                                <p class="mt-1 text-gray-900 dark:text-gray-100 font-mono">
                                    {{ $question['id'] }}
                                </p>
                            </div>
                        @endif
                        
                        @if (isset($question['type']))
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('ai-quiz.questions.type') }}
                                </label>
                                <p class="mt-1 text-gray-900 dark:text-gray-100">
                                    {{ $question['type'] }}
                                </p>
                            </div>
                        @endif
                        
                        @if (isset($question['time_limit']))
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('ai-quiz.questions.time_limit') }}
                                </label>
                                <p class="mt-1 text-gray-900 dark:text-gray-100">
                                    {{ $question['time_limit'] }} {{ __('ai-quiz.questions.seconds') }}
                                </p>
                            </div>
                        @endif
                        
                        @if (isset($question['skill_level']))
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    {{ __('ai-quiz.questions.skill_level') }}
                                </label>
                                <p class="mt-1 text-gray-900 dark:text-gray-100">
                                    {{ $question['skill_level'] }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        {{-- Summary Footer --}}
        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 mt-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-center">
                <div>
                    <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">
                        {{ count($questions) }}
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('ai-quiz.questions.total_questions') }}
                    </div>
                </div>
                <div>
                    @php
                        $totalPoints = array_sum(array_column(array_filter($questions, fn($q) => isset($q['points'])), 'points'));
                    @endphp
                    <div class="text-2xl font-bold text-green-600 dark:text-green-400">
                        {{ $totalPoints ?: '--' }}
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('ai-quiz.questions.total_points') }}
                    </div>
                </div>
                <div>
                    @php
                        $estimatedTime = count($questions) * 2; // 2 minutes per question average
                        if ($totalTimeLimit = array_sum(array_column(array_filter($questions, fn($q) => isset($q['time_limit'])), 'time_limit'))) {
                            $estimatedTime = ceil($totalTimeLimit / 60);
                        }
                    @endphp
                    <div class="text-2xl font-bold text-purple-600 dark:text-purple-400">
                        {{ $estimatedTime }}
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('ai-quiz.questions.estimated_minutes') }}
                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- No Questions Available --}}
        <div class="text-center py-12">
            <x-heroicon-m-question-mark-circle class="mx-auto h-12 w-12 text-gray-400" />
            <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-gray-100">
                {{ __('ai-quiz.questions.no_questions') }}
            </h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                {{ __('ai-quiz.questions.no_questions_description') }}
            </p>
        </div>
    @endif
</div>