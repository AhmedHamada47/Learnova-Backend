<?php

namespace App\Filament\Tenant\Resources\ExaminationResource;

use App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource\Pages;
use App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource\RelationManagers\ModelsRelationManager;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Examination\ExamCategory;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class OfflineExamResource extends Resource
{
    protected static ?string $model = OfflineExam::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationGroup = 'Examination';
    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('filament/navigation.examination');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament/navigation.online_exams');
    }

    public static function getModelLabel(): string
    {
        return __('filament/navigation.online_exams');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/navigation.online_exams');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('messages.exam_info'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label(__('messages.name')),
                        Forms\Components\Textarea::make('description')
                            ->label(__('messages.description'))
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('total_marks')
                            ->numeric()
                            ->required()
                            ->label(__('messages.total_marks')),
                        Forms\Components\DateTimePicker::make('examine_at')
                            ->required()
                            ->label(__('messages.exam_date')),
                    ])->columns(2),

                Forms\Components\Section::make(__('messages.exam_details'))
                    ->schema([
                        Forms\Components\Select::make('education_level_id')
                            ->label(__('messages.education_level'))
                            ->options(EducationLevel::all()->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('exam_category_id')
                            ->label(__('messages.exam_category'))
                            ->options(ExamCategory::all()->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('course_id')
                            ->label(__('messages.course'))
                            ->options(Course::all()->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('instructor_id')
                            ->label(__('messages.instructor'))
                            ->relationship('instructor', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->maxLength(255)
                                    ->label(__('messages.name')),
                                Forms\Components\TextInput::make('email')
                                    ->email()
                                    ->required()
                                    ->maxLength(255)
                                    ->label(__('messages.email')),
                                Forms\Components\TextInput::make('password')
                                    ->password()
                                    ->required()
                                    ->maxLength(255)
                                    ->label(__('messages.password')),
                            ])
                            ->createOptionModalHeading(__('messages.create_new_instructor'))
                            ->required()
                            ->helperText(function () {
                                $instructorCount = User::role('instructor')->count();
                                if ($instructorCount === 0) {
                                    return __('messages.no_instructors_available');
                                }
                                return null;
                            }),
                        Forms\Components\Hidden::make('creator_id')
                            ->default(fn () => auth()->id())
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label(__('messages.name')),
                Tables\Columns\TextColumn::make('course.name')
                    ->searchable()
                    ->sortable()
                    ->label(__('messages.course')),
                Tables\Columns\TextColumn::make('educationLevel.name')
                    ->searchable()
                    ->sortable()
                    ->label(__('messages.education_level')),
                Tables\Columns\TextColumn::make('examCategory.name')
                    ->searchable()
                    ->sortable()
                    ->label(__('messages.exam_category')),
                Tables\Columns\TextColumn::make('instructor.name')
                    ->searchable()
                    ->sortable()
                    ->label(__('messages.instructor')),
                Tables\Columns\TextColumn::make('total_marks')
                    ->numeric()
                    ->sortable()
                    ->label(__('messages.total_marks')),
                Tables\Columns\TextColumn::make('examine_at')
                    ->dateTime()
                    ->sortable()
                    ->label(__('messages.exam_date')),
                Tables\Columns\TextColumn::make('models_count')
                    ->counts('models')
                    ->label(__('messages.exam_models')),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label(__('messages.created_at')),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label(__('messages.updated_at')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('education_level_id')
                    ->label(__('messages.education_level'))
                    ->options(EducationLevel::all()->pluck('name', 'id'))
                    ->searchable(),
                Tables\Filters\SelectFilter::make('exam_category_id')
                    ->label(__('messages.exam_category'))
                    ->options(ExamCategory::all()->pluck('name', 'id'))
                    ->searchable(),
                Tables\Filters\SelectFilter::make('course_id')
                    ->label(__('messages.course'))
                    ->options(Course::all()->pluck('name', 'id'))
                    ->searchable(),
                Tables\Filters\SelectFilter::make('instructor_id')
                    ->label(__('messages.instructor'))
                    ->relationship('instructor', 'name')
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make()->label(__('messages.edit')),
                    Tables\Actions\DeleteAction::make()->label(__('messages.delete')),
                    Tables\Actions\Action::make('addExamModel')
                        ->label(__('messages.add_exam_model'))
                        ->icon('heroicon-o-plus-circle')
                        ->color('primary')
                        ->form([
                            Forms\Components\TextInput::make('model_code')
                                ->required()
                                ->maxLength(255)
                                ->label(__('messages.model_code')),
                        ])
                        ->action(function (OfflineExam $record, array $data): void {
                            $record->models()->create([
                                'model_code' => $data['model_code'],
                            ]);

                            // Show success notification
                            Notification::make()
                                ->success()
                                ->title(__('messages.exam_model_created'))
                                ->send();
                        }),
                    Tables\Actions\Action::make('manageExamItems')
                        ->label(__('messages.manage_exam_items'))
                        ->icon('heroicon-o-clipboard-document-list')
                        ->url(fn (OfflineExam $record) => static::getUrl('examItems', ['record' => $record]))
                        ->color('success'),
                    Tables\Actions\Action::make('student_answers')
                        ->label(__('messages.student_answers'))
                        ->url(fn (OfflineExam $record) => static::getUrl('student-answers', ['record' => $record]))
                        ->icon('heroicon-o-clipboard-document-check')
                        ->visible(fn () => auth()->user()->can('manage', OfflineExam::class)),
                    Tables\Actions\Action::make('downloadExamPdf')
                        ->label(__('messages.download_exam_pdf'))
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('success')
                        ->modalHeading(__('messages.download_exam_pdf'))
                        ->modalDescription(__('messages.select_model_to_download'))
                        ->modalSubmitActionLabel(__('messages.download'))
                        ->form(function (OfflineExam $record) {
                            $models = $record->models()->pluck('model_code', 'id');
                            
                            if ($models->count() === 0) {
                                return [
                                    Forms\Components\Placeholder::make('no_models')
                                        ->content(__('messages.no_models_available'))
                                        ->extraAttributes(['class' => 'text-danger'])
                                ];
                            }
                            
                            return [
                                Forms\Components\Select::make('model_id')
                                    ->label(__('messages.model'))
                                    ->options($models)
                                    ->required(),
                                    
                                Forms\Components\Checkbox::make('include_answer_key')
                                    ->label(__('messages.include_answer_key'))
                                    ->default(false)
                                    ->visible(fn () => auth()->user()->can('manage', OfflineExam::class)),
                                    
                                Forms\Components\ToggleButtons::make('paper_size')
                                    ->label(__('messages.paper_size'))
                                    ->options([
                                        'a4' => 'A4',
                                        'letter' => 'Letter',
                                    ])
                                    ->default('a4'),
                            ];
                        })
                        ->action(function (OfflineExam $record, array $data) {
                            $modelId = $data['model_id'] ?? null;
                            
                            if (!$modelId) {
                                Notification::make()
                                    ->title(__('messages.model_required'))
                                    ->danger()
                                    ->send();
                                return;
                            }
                            
                            $includeAnswerKey = $data['include_answer_key'] ?? false;
                            $paperSize = $data['paper_size'] ?? 'a4';
                            
                            // Redirect to the download route with query parameters
                            return redirect()->route('tenant.exam-models.download-pdf', [
                                'model' => $modelId,
                                'include_answer_key' => $includeAnswerKey,
                                'paper_size' => $paperSize,
                            ]);
                        })
                        ->requiresConfirmation(false)
                        ->visible(function (OfflineExam $record) {
                            // Only show if the exam has at least one model
                            return $record->models()->exists();
                        }),
                ])
                ->label(__('messages.actions'))
                ->icon('heroicon-m-ellipsis-vertical')
                ->button(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label(__('messages.delete_selected')),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ModelsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOfflineExams::route('/'),
            'create' => Pages\CreateOfflineExam::route('/create'),
            'edit' => Pages\EditOfflineExam::route('/{record}/edit'),
            'student-answers' => Pages\ManageStudentAnswers::route('/{record}/student-answers'),
            'examItems' => Pages\ManageExamItems::route('/{record}/exam-items'),
        ];
    }
}
