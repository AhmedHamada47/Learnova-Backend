<x-filament::section>
    @php
    $staticQuestionClass = 'App\Models\Tenant\Examination\StaticQuestion';
    $randomQuestionClass = 'App\Models\Tenant\Examination\RandomQuestionsGroup';
    // Make sure $examItems is defined, if not, create an empty collection
    $examItems = $examItems ?? collect();
    @endphp

    @if($examItems->isEmpty())
        <div class="text-center py-4 text-gray-500">
            {{ __('online_exam.no_questions_selected') }}
        </div>
    @else
        <div class="space-y-4">
            @foreach($examItems as $index => $item)
                @php
                    if (!$item->linkable) {
                        continue; // Skip this item if linkable is null
                    }
                    
                    $type = get_class($item->linkable);
                    $isStatic = $type === $staticQuestionClass;
                    $typeText = $isStatic ? __('online_exam.static_questions') : __('online_exam.random_question_groups');
                    
                    if ($isStatic) {
                        // Make sure the question relationship is loaded
                        if (!$item->linkable->question) {
                            $questionText = '(Question not found)';
                            $mark = $item->linkable->question_mark ?? 0;
                            $hardness = '';
                            $hardnessText = 'Unknown';
                            $courseIdea = 'Unknown';
                        } else {
                            $question = $item->linkable->question;
                            $questionText = $question->text ?? '';
                            $questionText = strip_tags($questionText);
                            $mark = $item->linkable->question_mark ?? 0;
                            $hardness = $question->hardness ?? '';
                            $hardnessText = [
                                '1' => __('question.easy'),
                                '2' => __('question.medium'),
                                '3' => __('question.hard'),
                            ][$hardness] ?? $hardness;
                            $courseIdea = $question->courseIdea->name ?? 'Unknown Course Idea';
                        }
                    } else {
                        $questionCount = $item->linkable->question_count ?? 0;
                        $mark = $item->linkable->question_mark ?? 0;
                        $totalMarks = $mark * $questionCount;
                        $hardness = $item->linkable->hardness_level ?? '';
                        $hardnessText = [
                            '1' => __('question.easy'),
                            '2' => __('question.medium'),
                            '3' => __('question.hard'),
                        ][$hardness] ?? $hardness;
                        // Now that we properly loaded the relationship in the controller,
                        // we can directly access it
                        $courseIdea = $item->linkable->courseIdea->name ?? 'Unknown Course Idea';
                    }
                @endphp

                <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
                    <div class="flex items-center justify-between bg-gray-50 px-4 py-2">
                        <div class="flex items-center space-x-2">
                            <span class="inline-flex items-center justify-center rounded-full bg-primary-50 px-2.5 py-0.5 text-primary-700">
                                {{ $index + 1 }}
                            </span>
                            <span class="text-sm font-medium text-gray-700">{{ $typeText }}</span>
                            <span class="text-sm font-medium text-gray-500">{{ $courseIdea }}</span>
                        </div>
                        <div class="flex items-center space-x-2">
                            @if($isStatic)
                                <button
                                    type="button"
                                    x-data
                                    x-on:click="$dispatch('edit-question-mark', { id: {{ $item->linkable->id }}, mark: {{ $mark }} })"
                                    class="text-blue-600 hover:text-blue-900 inline-flex items-center gap-1 text-sm font-medium"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21h-9.5A2.25 2.25 0 014 18.75V8.25A2.25 2.25 0 016.25 6H11" />
                                    </svg>
                                    {{ __('static-question.actions.edit_mark') }}
                                </button>
                            @endif
                            <button
                                type="button"
                                x-data
                                x-on:click="if(confirm('{{ __('general.are_you_sure') }}')) { $dispatch('remove-question', { id: {{ $item->id }} }) }"
                                class="text-red-600 hover:text-red-900 inline-flex items-center gap-1 text-sm font-medium"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                </svg>
                                {{ __('online_exam.remove_question') }}
                            </button>
                        </div>
                    </div>
                    <div class="p-4">
                        @if($isStatic)
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('online_exam.question') }}</label>
                                    <div class="border border-gray-300 rounded-md px-4 py-3 bg-gray-50">
                                        {{ $questionText }}
                                    </div>
                                </div>
                                <div class="grid grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('online_exam.hardness_level') }}</label>
                                        <div class="border border-gray-300 rounded-md px-4 py-2 bg-gray-50">
                                            {{ $hardnessText }}
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('online_exam.question_mark') }}</label>
                                        <div class="border border-gray-300 rounded-md px-4 py-2 bg-gray-50 font-semibold">
                                            {{ $mark }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="space-y-4">
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('online_exam.question_count') }}</label>
                                        <div class="border border-gray-300 rounded-md px-4 py-2 bg-gray-50">
                                            {{ $questionCount }} {{ __('online_exam.questions') }}
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('online_exam.hardness_level') }}</label>
                                        <div class="border border-gray-300 rounded-md px-4 py-2 bg-gray-50">
                                            {{ $hardnessText }}
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">{{ __('online_exam.question_mark') }}</label>
                                        <div class="border border-gray-300 rounded-md px-4 py-2 bg-gray-50 font-semibold">
                                            {{ $mark }} × {{ $questionCount }} = {{ $totalMarks }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament::section>