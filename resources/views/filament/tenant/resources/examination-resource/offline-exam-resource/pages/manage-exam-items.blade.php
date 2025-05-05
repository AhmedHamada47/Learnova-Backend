<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            {{ __('messages.exam_details') }}
        </x-slot>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('messages.name') }}</p>
                <p class="mt-1">{{ $record->name }}</p>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('messages.course') }}</p>
                <p class="mt-1">{{ $record->course->name ?? '--' }}</p>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('messages.total_marks') }}</p>
                <p class="mt-1">{{ $record->total_marks }}</p>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">
            {{ __('messages.current_exam_items') }}
        </x-slot>

        @if($this->form->getState()['existing_items'] ?? null)
            {!! $this->form->getState()['existing_items'] !!}
        @else
            <div class="p-4 bg-gray-50 rounded-lg">
                <p class="text-gray-500">{{ __('messages.no_questions_selected') }}</p>
            </div>
        @endif
    </x-filament::section>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <x-filament::section>
            <x-slot name="heading">
                {{ __('messages.add_static_question') }}
            </x-slot>

            <x-slot name="description">
                {{ __('messages.add_static_question_description') }}
            </x-slot>

            {{ $this->form->renderField('staticQuestionData.question_id') }}
            {{ $this->form->renderField('staticQuestionData.question_mark') }}

            <div class="mt-4">
                {{ $this->form->getAction('addStaticQuestion') }}
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                {{ __('messages.add_random_question_groups') }}
            </x-slot>

            <x-slot name="description">
                {{ __('messages.add_random_questions_group_description') }}
            </x-slot>

            {{ $this->form->renderField('randomGroupData.course_idea_id') }}
            {{ $this->form->renderField('randomGroupData.hardness_level') }}
            {{ $this->form->renderField('randomGroupData.question_count') }}
            {{ $this->form->renderField('randomGroupData.question_mark') }}

            <div class="mt-4">
                {{ $this->form->getAction('addRandomQuestionGroup') }}
            </div>
        </x-filament::section>
    </div>

    <x-filament::section>
        <x-slot name="heading">
            {{ __('messages.summary') }}
        </x-slot>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('messages.total_items') }}</p>
                <p class="mt-1">{{ $this->form->getState()['total_items'] ?? '0' }}</p>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('messages.total_questions') }}</p>
                <p class="mt-1">{{ $this->form->getState()['total_questions'] ?? '0' }}</p>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('messages.total_marks') }}</p>
                <p class="mt-1">{{ $this->form->getState()['total_marks'] ?? '0' }}</p>
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
