<x-filament::page>
    <x-filament::section>
        <div class="space-y-4">
            <h2 class="text-xl font-bold">{{ __('messages.exam_details') }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h3 class="font-medium">{{ __('messages.name') }}</h3>
                    <p>{{ $record->name }}</p>
                </div>

                <div>
                    <h3 class="font-medium">{{ __('messages.course') }}</h3>
                    <p>{{ $record->course->name }}</p>
                </div>

                <div>
                    <h3 class="font-medium">{{ __('messages.education_level') }}</h3>
                    <p>{{ $record->educationLevel->name }}</p>
                </div>

                <div>
                    <h3 class="font-medium">{{ __('messages.total_marks') }}</h3>
                    <p>{{ $record->total_marks }}</p>
                </div>

                <div>
                    <h3 class="font-medium">{{ __('messages.exam_date') }}</h3>
                    <p>{{ $record->examine_at->format('Y-m-d H:i') }}</p>
                </div>

                <div>
                    <h3 class="font-medium">{{ __('messages.instructor') }}</h3>
                    <p>{{ $record->instructor->name }}</p>
                </div>
            </div>
        </div>
    </x-filament::section>

    <x-filament::section>
        <div class="space-y-4">
            <h2 class="text-xl font-bold">{{ __('messages.student_marks') }}</h2>

            {{ $this->getStudentTable() }}
        </div>
    </x-filament::section>
</x-filament::page>
