<div class="space-y-6">
    <!-- Exam Section Buttons -->
    <div class="grid grid-cols-5 gap-4">
        <!-- Quick Question Button -->
        <div class="bg-gray-900 shadow rounded-lg p-4 text-center">
            <button type="button" x-data="{}" x-on:click="$dispatch('open-modal', { id: 'add-quick-question-modal' })" class="text-green-500 flex flex-col items-center justify-center w-full h-full">
                <span class="text-xl font-bold">{{ __('messages.add_static_question') }}</span>
                <span class="text-3xl mt-2">+</span>
            </button>
        </div>
        
        <!-- Sort Questions Button -->
        <div class="bg-gray-900 shadow rounded-lg p-4 text-center">
            <button type="button" x-data="{}" x-on:click="$dispatch('open-modal', { id: 'sort-questions-modal' })" class="text-blue-500 flex flex-col items-center justify-center w-full h-full">
                <span class="text-xl font-bold">{{ __('messages.sort_questions') }}</span>
                <span class="text-3xl mt-2">⇅</span>
            </button>
        </div>
        
        <!-- Add Static Question Button -->
        <div class="bg-gray-900 shadow rounded-lg p-4 text-center">
            <button type="button" x-data="{}" x-on:click="$dispatch('open-modal', { id: 'add-static-question-modal' })" class="text-blue-500 flex flex-col items-center justify-center w-full h-full">
                <span class="text-xl font-bold">{{ __('messages.add_static_question') }}</span>
                <span class="text-3xl mt-2">+</span>
            </button>
        </div>
        
        <!-- Add Question Group Button -->
        <div class="bg-gray-900 shadow rounded-lg p-4 text-center">
            <button type="button" x-data="{}" x-on:click="$dispatch('open-modal', { id: 'add-random-group-modal' })" class="text-blue-600 flex flex-col items-center justify-center w-full h-full">
                <span class="text-xl font-bold">{{ __('messages.add_random_questions_group') }}</span>
                <span class="text-3xl mt-2">+</span>
            </button>
        </div>
        
        <!-- Add Section Button -->
        <div class="bg-gray-900 shadow rounded-lg p-4 text-center">
            <button type="button" x-data="{}" x-on:click="$dispatch('open-modal', { id: 'add-section-modal' })" class="text-blue-400 flex flex-col items-center justify-center w-full h-full">
                <span class="text-xl font-bold">{{ __('messages.add_section') }}</span>
                <span class="text-3xl mt-2">+</span>
            </button>
        </div>
    </div>
    
    <!-- Warning Message -->
    <div class="border border-yellow-500 bg-yellow-50 text-yellow-800 rounded-lg p-3 flex items-center">
        <span class="mr-2 text-2xl">⚠️</span>
        <p class="text-sm">{{ __('messages.exam_modification_warning') }}</p>
    </div>
</div>

<!-- Add Quick Question Modal -->
<x-filament::modal id="add-quick-question-modal" width="md">
    <form wire:submit.prevent="addStaticQuestion">
        <x-slot name="heading">{{ __('messages.add_static_question') }}</x-slot>
        <x-slot name="description">{{ __('messages.add_static_question_description') }}</x-slot>
    
        <div class="space-y-4">
            <div>
                <x-filament::input.wrapper>
                    <x-filament::input.select
                        wire:model.defer="questionId"
                        label="{{ __('messages.question') }}"
                        required
                    >
                        <option value="">{{ __('messages.select_question') }}</option>
                        @php
                            $courseId = $record->course_id;
                            $courseIdeaIds = \App\Models\Tenant\Education\CourseIdea::where('course_id', $courseId)->pluck('id')->toArray();
                            $questions = \App\Models\Tenant\Examination\Question::whereIn('course_idea_id', $courseIdeaIds)->get();
                        @endphp
                        
                        @foreach($questions as $question)
                            <option value="{{ $question->id }}">{{ $question->name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            
            <div>
                <x-filament::input.wrapper>
                    <x-filament::input.text
                        wire:model.defer="questionMark"
                        label="{{ __('messages.question_mark') }}"
                        type="number"
                        step="0.5"
                        min="0"
                        required
                    />
                </x-filament::input.wrapper>
            </div>
            
            <div>
                <x-filament::input.wrapper>
                    <x-filament::input.text
                        wire:model.defer="order"
                        label="{{ __('messages.order') }}"
                        type="number"
                        min="1"
                        required
                    />
                </x-filament::input.wrapper>
            </div>
        </div>
        
        <x-slot name="footer">
            <x-filament::button wire:click="$dispatch('close-modal', { id: 'add-quick-question-modal' })" color="secondary">
                {{ __('messages.cancel') }}
            </x-filament::button>
            
            <x-filament::button type="submit" wire:loading.attr="disabled">
                {{ __('messages.add') }}
            </x-filament::button>
        </x-slot>
    </form>
</x-filament::modal>

<!-- Add Random Questions Group Modal -->
<x-filament::modal id="add-random-group-modal" width="md">
    <form wire:submit.prevent="addRandomQuestionsGroup">
        <x-slot name="heading">{{ __('messages.add_random_questions_group') }}</x-slot>
        <x-slot name="description">{{ __('messages.add_random_questions_group_description') }}</x-slot>
    
        <div class="space-y-4">
            <div>
                <x-filament::input.wrapper>
                    <x-filament::input.select
                        wire:model.defer="courseIdeaId"
                        label="{{ __('messages.course_idea') }}"
                        required
                    >
                        <option value="">{{ __('messages.select_course_idea') }}</option>
                        @php
                            $courseId = $record->course_id;
                            $courseIdeas = \App\Models\Tenant\Education\CourseIdea::where('course_id', $courseId)->get();
                        @endphp
                        
                        @foreach($courseIdeas as $idea)
                            <option value="{{ $idea->id }}">{{ $idea->name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <x-filament::input.wrapper>
                        <x-filament::input.text
                            wire:model.defer="questionCount"
                            label="{{ __('messages.question_count') }}"
                            type="number"
                            min="1"
                            required
                        />
                    </x-filament::input.wrapper>
                </div>
                
                <div>
                    <x-filament::input.wrapper>
                        <x-filament::input.text
                            wire:model.defer="questionMark"
                            label="{{ __('messages.question_mark') }}"
                            type="number"
                            step="0.5"
                            min="0"
                            required
                        />
                    </x-filament::input.wrapper>
                </div>
                
                <div>
                    <x-filament::input.wrapper>
                        <x-filament::input.select
                            wire:model.defer="hardnessLevel"
                            label="{{ __('messages.hardness_level') }}"
                            required
                        >
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
            </div>
            
            <div>
                <x-filament::input.wrapper>
                    <x-filament::input.text
                        wire:model.defer="order"
                        label="{{ __('messages.order') }}"
                        type="number"
                        min="1"
                        required
                    />
                </x-filament::input.wrapper>
            </div>
        </div>
        
        <x-slot name="footer">
            <x-filament::button wire:click="$dispatch('close-modal', { id: 'add-random-group-modal' })" color="secondary">
                {{ __('messages.cancel') }}
            </x-filament::button>
            
            <x-filament::button type="submit" wire:loading.attr="disabled">
                {{ __('messages.add') }}
            </x-filament::button>
        </x-slot>
    </form>
</x-filament::modal>