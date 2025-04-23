<?php

namespace App\Filament\Tenant\Resources\OnlineExam\Pages;

use App\Filament\Tenant\Resources\OnlineExam\OnlineExamResource;
use App\Models\Tenant\Examination\OnlineExam;
use Filament\Forms;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateOnlineExam extends CreateRecord
{
    use CreateRecord\Concerns\HasWizard;

    protected static string $resource = OnlineExamResource::class;

    protected function getSteps(): array
    {
        return [
            // Step 1: Basic Exam Information
            Step::make(__('online_exam.basic_info'))
                ->icon('heroicon-o-information-circle')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label(__('online_exam.name'))
                        ->required()
                        ->maxLength(255),

                    Forms\Components\Textarea::make('description')
                        ->label(__('online_exam.description'))
                        ->maxLength(1000)
                        ->columnSpanFull(),

                    Forms\Components\Select::make('course_id')
                        ->label(__('online_exam.course'))
                        ->relationship('course', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    Forms\Components\Select::make('education_level_id')
                        ->label(__('online_exam.education_level'))
                        ->relationship('educationLevel', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    Forms\Components\Select::make('exam_category_id')
                        ->label(__('online_exam.exam_category'))
                        ->relationship('examCategory', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    Forms\Components\DateTimePicker::make('start_at')
                        ->label(__('online_exam.start_at'))
                        ->required(),

                    Forms\Components\DateTimePicker::make('end_at')
                        ->label(__('online_exam.end_at'))
                        ->required()
                        ->after('start_at'),
                ]),

            // Step 2: Exam Settings
            Step::make(__('online_exam.exam_settings'))
                ->icon('heroicon-o-cog')
                ->schema([
                    Forms\Components\TextInput::make('allowed_chances')
                        ->label(__('online_exam.allowed_chances'))
                        ->numeric()
                        ->required()
                        ->default(1)
                        ->minValue(1),

                    Forms\Components\TextInput::make('duration_in_minutes')
                        ->label(__('online_exam.duration_in_minutes'))
                        ->numeric()
                        ->required()
                        ->default(60)
                        ->minValue(1)
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set) {
                            $set('duration_in_seconds', intval($state) * 60);
                        }),

                    Forms\Components\Hidden::make('duration_in_seconds')
                        ->default(3600),

                    Forms\Components\TextInput::make('min_percentage')
                        ->label(__('online_exam.min_percentage'))
                        ->numeric()
                        ->required()
                        ->default(60)
                        ->minValue(1)
                        ->maxValue(100),

                    Forms\Components\TextInput::make('question_number')
                        ->label(__('online_exam.question_number'))
                        ->numeric()
                        ->required()
                        ->default(10)
                        ->minValue(1),

                    Forms\Components\Grid::make()
                        ->schema([
                            Forms\Components\Toggle::make('is_published')
                                ->label(__('online_exam.is_published'))
                                ->default(false),

                            Forms\Components\Toggle::make('random_questions')
                                ->label(__('online_exam.random_questions'))
                                ->default(false),

                            Forms\Components\Toggle::make('show_student_answers_after_finish')
                                ->label(__('online_exam.show_student_answers_after_finish'))
                                ->default(true),

                            Forms\Components\Toggle::make('show_correct_answers_after_finish')
                                ->label(__('online_exam.show_correct_answers_after_finish'))
                                ->default(false),

                            Forms\Components\Toggle::make('show_correct_answers_directly')
                                ->label(__('online_exam.show_correct_answers_directly'))
                                ->default(false),

                            Forms\Components\Toggle::make('show_explanation')
                                ->label(__('online_exam.show_explanation'))
                                ->default(true),
                        ]),
                ]),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Set the user_id to the current user
        $data['user_id'] = auth()->id();
        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
