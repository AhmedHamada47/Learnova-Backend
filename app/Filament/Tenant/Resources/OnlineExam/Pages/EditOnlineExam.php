<?php

namespace App\Filament\Tenant\Resources\OnlineExam\Pages;

use App\Filament\Tenant\Resources\OnlineExam\OnlineExamResource;
use App\Models\Tenant\Examination\OnlineExam;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;

class EditOnlineExam extends EditRecord
{
    protected static string $resource = OnlineExamResource::class;

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                // Use tabs for better organization of the form
                Forms\Components\Tabs::make('Tabs')
                    ->tabs([
                        // Basic Information Tab
                        Forms\Components\Tabs\Tab::make(__('online_exam.basic_info'))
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

                                Forms\Components\Grid::make()
                                    ->schema([
                                        Forms\Components\DateTimePicker::make('start_at')
                                            ->label(__('online_exam.start_at'))
                                            ->required(),

                                        Forms\Components\DateTimePicker::make('end_at')
                                            ->label(__('online_exam.end_at'))
                                            ->required()
                                            ->after('start_at'),
                                    ])
                                    ->columns(2),
                            ]),

                        // Exam Settings Tab
                        Forms\Components\Tabs\Tab::make(__('online_exam.exam_settings'))
                            ->icon('heroicon-o-cog')
                            ->schema([
                                Forms\Components\Grid::make()
                                    ->schema([
                                        Forms\Components\TextInput::make('allowed_chances')
                                            ->label(__('online_exam.allowed_chances'))
                                            ->numeric()
                                            ->required()
                                            ->minValue(1),

                                        Forms\Components\TextInput::make('duration_in_seconds')
                                            ->label(__('online_exam.duration_in_seconds'))
                                            ->numeric()
                                            ->required()
                                            ->minValue(60)
                                            ->suffix(__('online_exam.seconds')),

                                        Forms\Components\TextInput::make('min_percentage')
                                            ->label(__('online_exam.min_percentage'))
                                            ->numeric()
                                            ->required()
                                            ->minValue(1)
                                            ->maxValue(100)
                                            ->suffix('%'),

                                        Forms\Components\TextInput::make('question_number')
                                            ->label(__('online_exam.question_number'))
                                            ->numeric()
                                            ->required()
                                            ->minValue(1),
                                    ])
                                    ->columns(2),

                                Forms\Components\Grid::make()
                                    ->schema([
                                        Forms\Components\Toggle::make('is_published')
                                            ->label(__('online_exam.is_published'))
                                            ->helperText(__('online_exam.is_published_help')),

                                        Forms\Components\Toggle::make('random_questions')
                                            ->label(__('online_exam.random_questions'))
                                            ->helperText(__('online_exam.random_questions_help')),

                                        Forms\Components\Toggle::make('show_student_answers_after_finish')
                                            ->label(__('online_exam.show_student_answers_after_finish'))
                                            ->helperText(__('online_exam.show_student_answers_help')),

                                        Forms\Components\Toggle::make('show_correct_answers_after_finish')
                                            ->label(__('online_exam.show_correct_answers_after_finish'))
                                            ->helperText(__('online_exam.show_correct_answers_finish_help')),

                                        Forms\Components\Toggle::make('show_correct_answers_directly')
                                            ->label(__('online_exam.show_correct_answers_directly'))
                                            ->helperText(__('online_exam.show_correct_answers_directly_help')),

                                        Forms\Components\Toggle::make('show_explanation')
                                            ->label(__('online_exam.show_explanation'))
                                            ->helperText(__('online_exam.show_explanation_help')),
                                    ])
                                    ->columns(2),

                                Forms\Components\Section::make(__('online_exam.warning'))
                                    ->description(__('online_exam.exam_modification_warning'))
                                    ->schema([])
                                    ->collapsed(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('manageExamItems')
                ->label(__('online_exam.manage_exam_items'))
                ->icon('heroicon-o-clipboard-document-list')
                ->url(fn () => $this->getResource()::getUrl('examItems', ['record' => $this->record]))
                ->color('primary'),

            Actions\DeleteAction::make()
                ->label(__('online_exam.delete')),
        ];
    }

    // Override policy check to use the proper policy
    protected function authorizeAccess(): void
    {
        // Use the proper policy authorization method for update
        $this->authorize('update', $this->record);
    }

    // Hook to handle side effects when the record is saved
    protected function afterSave(): void
    {
        Notification::make()
            ->title(__('online_exam.saved_successfully'))
            ->success()
            ->send();
    }
}
