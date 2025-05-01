<x-filament::page>
    <div class="mb-6">
        <h2 class="text-xl font-bold">{{ $record->name }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mt-4">
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold text-primary-600">{{ __('online_exam.course') }}</h3>
                <p>{{ $record->course->name ?? '-' }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold text-primary-600">{{ __('online_exam.education_level') }}</h3>
                <p>{{ $record->educationLevel->name ?? '-' }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold text-primary-600">{{ __('online_exam.exam_category') }}</h3>
                <p>{{ $record->examCategory->name ?? '-' }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold text-primary-600">{{ __('online_exam.min_percentage') }}</h3>
                <p>{{ $record->min_percentage }}%</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold text-primary-600">{{ __('online_exam.question_number') }}</h3>
                <p>{{ $record->question_number }}</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold text-primary-600">{{ __('online_exam.allowed_chances') }}</h3>
                <p>{{ $record->allowed_chances }}</p>
            </div>
        </div>
    </div>

    {{ $this->table }}
</x-filament::page>
