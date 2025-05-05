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
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('messages.instructor') }}</p>
                <p class="mt-1">{{ $record->instructor->name ?? '--' }}</p>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('messages.examine_at') }}</p>
                <p class="mt-1">{{ $record->examine_at ? $record->examine_at->format('Y-m-d H:i') : '--' }}</p>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('messages.exam_models') }}</p>
                <p class="mt-1">{{ $record->models()->count() }}</p>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">
            {{ __('messages.student_answers') }}
        </x-slot>

        <div>
            @if ($record->models()->count() > 0)
                <!-- Student Answers Form -->
                <form wire:submit="saveStudentAnswer">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label for="modelSelect" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('messages.select_exam_model') }}
                            </label>
                            <select id="modelSelect" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm rounded-md">
                                @foreach($record->models as $model)
                                    <option value="{{ $model->id }}">{{ $model->model_code }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="studentSelect" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('messages.select_student') }}
                            </label>
                            <select wire:model="newStudentId" id="studentSelect" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm rounded-md">
                                <option value="">{{ __('messages.select_student') }}</option>
                                @foreach(\App\Models\Tenant\Users\User::where('type','student')->orderBy('name')->get() as $student)
                                    <option value="{{ $student->id }}">{{ $student->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="markInput" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ __('messages.awarded_mark') }}
                            </label>
                            <input type="number" wire:model="newStudentMark" id="markInput" min="0" max="{{ $record->total_marks }}" class="mt-1 block w-full border-gray-300 focus:border-primary-500 focus:ring-primary-500 rounded-md shadow-sm" placeholder="{{ __('messages.enter_mark') }}">
                            <p class="mt-1 text-xs text-gray-500">{{ __('messages.max_mark_is', ['max' => $record->total_marks]) }}</p>
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <x-filament::button type="submit">
                            @if($editingAnswerId)
                                {{ __('messages.update_answer') }}
                            @else
                                {{ __('messages.add_student_answer') }}
                            @endif
                        </x-filament::button>
                    </div>
                </form>

                <div class="mt-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">{{ __('messages.student_answers') }}</h3>

                    @php
                        $model = $record->models()->first();
                        $answers = $model ? $model->studentAnswers()->with('student')->get() : collect([]);
                    @endphp

                    @if($answers->isNotEmpty())
                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead>
                                    <tr>
                                        <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('messages.student') }}</th>
                                        <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('messages.awarded_mark') }}</th>
                                        <th class="px-6 py-3 bg-gray-50 dark:bg-gray-800 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">{{ __('messages.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-700 divide-y divide-gray-200 dark:divide-gray-600">
                                    @foreach($answers as $answer)
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-200">{{ $answer->student->name ?? '--' }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{{ $answer->student_awarded_mark }} / {{ $record->total_marks }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <button wire:click="editStudentAnswer({{ $answer->id }})" class="text-primary-600 hover:text-primary-900 dark:text-primary-500 dark:hover:text-primary-400">
                                                    {{ __('messages.edit') }}
                                                </button>
                                                <button wire:click="deleteStudentAnswer({{ $answer->id }})" class="ml-4 text-red-600 hover:text-red-900 dark:text-red-500 dark:hover:text-red-400">
                                                    {{ __('messages.delete') }}
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="mt-4 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                            <p class="text-gray-500 dark:text-gray-400">{{ __('messages.no_student_answers_yet') }}</p>
                        </div>
                    @endif
                </div>
            @else
                <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-yellow-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-yellow-800">{{ __('messages.no_exam_models_yet') }}</h3>
                            <div class="mt-2 text-sm text-yellow-700">
                                <p>{{ __('messages.create_exam_model_first') }}</p>
                            </div>
                            <div class="mt-4">
                                <div class="-mx-2 -my-1.5 flex">
                                    <a href="{{ route('filament.tenant.resources.examination-resource.offline-exam-resource.edit', $record) }}" class="bg-yellow-50 px-2 py-1.5 rounded-md text-sm font-medium text-yellow-800 hover:bg-yellow-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-600">
                                        {{ __('messages.create_exam_model') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>
