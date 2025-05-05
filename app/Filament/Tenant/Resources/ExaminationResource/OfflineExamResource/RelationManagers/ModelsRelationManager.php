<?php

namespace App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource\RelationManagers;

use App\Models\Tenant\Examination\OfflineExamModelsQuestion;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use App\Models\Tenant\Examination\StaticQuestion;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class ModelsRelationManager extends RelationManager
{
    protected static string $relationship = 'models';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('messages.exam_models');
    }

    protected function getTableHeading(): string
    {
        return __('messages.exam_models');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('model_code')
                    ->required()
                    ->maxLength(255)
                    ->label(__('messages.model_code')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('model_code')
            ->columns([
                Tables\Columns\TextColumn::make('model_code')
                    ->searchable()
                    ->sortable()
                    ->label(__('messages.model_code')),
                Tables\Columns\TextColumn::make('questions_count')
                    ->counts('questions')
                    ->label(__('messages.questions_count')),
                Tables\Columns\TextColumn::make('studentAnswers_count')
                    ->counts('studentAnswers')
                    ->label(__('messages.student_answers_count')),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label(__('messages.created_at')),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label(__('messages.add_model'))
                    ->successNotificationTitle(__('messages.exam_model_created')),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label(__('messages.edit'))
                    ->successNotificationTitle(__('messages.exam_model_updated')),
                Tables\Actions\DeleteAction::make()
                    ->label(__('messages.delete'))
                    ->successNotificationTitle(__('messages.exam_model_deleted')),
                Tables\Actions\Action::make('auto_generate_questions')
                    ->label(__('messages.auto_generate_questions'))
                    ->icon('heroicon-o-sparkles')
                    ->requiresConfirmation()
                    ->modalHeading(__('messages.auto_generate_questions'))
                    ->modalDescription(function ($record) {
                        $questionCount = $record->questions()->count();
                        if ($questionCount > 0) {
                            return __('messages.auto_generate_questions_existing', ['count' => $questionCount]);
                        }
                        return __('messages.auto_generate_questions_confirm');
                    })
                    ->modalSubmitActionLabel(__('messages.generate'))
                    ->action(function ($record): void {
                        // Get the parent exam
                        $exam = $this->getOwnerRecord();
                        
                        // Get all exam items
                        $examItems = $exam->examItems()
                            ->with(['linkable'])
                            ->orderBy('order')
                            ->get();
                            
                        // Start transaction
                        DB::beginTransaction();
                        
                        try {
                            // Check if there are existing questions
                            $existingCount = $record->questions()->count();
                            if ($existingCount > 0) {
                                // Delete existing questions
                                $record->questions()->delete();
                            }
                            
                            // Array to store generated questions
                            $generatedQuestions = [];
                            
                            // Process each exam item
                            foreach ($examItems as $item) {
                                if ($item->linkable_type === StaticQuestion::class) {
                                    // Process static question
                                    $staticQuestion = $item->linkable;
                                    
                                    if ($staticQuestion && $staticQuestion->question_id) {
                                        $generatedQuestions[] = [
                                            'question_id' => $staticQuestion->question_id,
                                            'max_mark' => $staticQuestion->question_mark,
                                        ];
                                    }
                                } elseif ($item->linkable_type === RandomQuestionsGroup::class) {
                                    // Process random question group
                                    $randomGroup = $item->linkable;
                                    
                                    if ($randomGroup) {
                                        // Get course idea
                                        $courseIdeaId = $randomGroup->course_idea_id;
                                        $hardnessLevel = $randomGroup->hardness_level;
                                        $questionCount = $randomGroup->question_count;
                                        $questionMark = $randomGroup->question_mark;
                                        
                                        // Query for matching questions
                                        $questions = Question::where('course_idea_id', $courseIdeaId)
                                            ->where('hardness', $hardnessLevel)
                                            ->inRandomOrder()
                                            ->get();
                                            
                                        // Check if we have enough questions
                                        if ($questions->count() < $questionCount) {
                                            // Get the course idea name for better error message
                                            $courseIdeaName = "Unknown";
                                            $courseIdea = $randomGroup->courseIdea;
                                            if ($courseIdea) {
                                                $courseIdeaName = $courseIdea->name;
                                            }
                                            
                                            throw new \Exception(__(
                                                'messages.not_enough_questions_for_random_group',
                                                [
                                                    'found' => $questions->count(),
                                                    'needed' => $questionCount,
                                                    'course_idea' => $courseIdeaName,
                                                    'hardness' => $hardnessLevel
                                                ]
                                            ));
                                        }
                                        
                                        // Take only the number of questions we need
                                        $selectedQuestions = $questions->take($questionCount);
                                        
                                        // Add questions to generated list
                                        foreach ($selectedQuestions as $question) {
                                            $generatedQuestions[] = [
                                                'question_id' => $question->id,
                                                'max_mark' => $questionMark,
                                            ];
                                        }
                                    }
                                }
                            }
                            
                            // Create OfflineExamModelsQuestion records
                            foreach ($generatedQuestions as $question) {
                                OfflineExamModelsQuestion::create([
                                    'offline_exam_models_id' => $record->id,
                                    'question_id' => $question['question_id'],
                                    'max_mark' => $question['max_mark'],
                                    'creator_id' => auth()->id(),
                                ]);
                            }
                            
                            DB::commit();
                            
                            // Success message depends on whether we regenerated questions
                            if ($existingCount > 0) {
                                Notification::make()
                                    ->title(__('messages.questions_regenerated_successfully'))
                                    ->body(__('messages.questions_count', ['count' => count($generatedQuestions)]))
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title(__('messages.questions_generated_successfully'))
                                    ->body(__('messages.questions_count', ['count' => count($generatedQuestions)]))
                                    ->success()
                                    ->send();
                            }
                        } catch (\Exception $e) {
                            DB::rollBack();
                            
                            // Show error notification
                            Notification::make()
                                ->title(__('messages.error_generating_questions'))
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('download_pdf')
                    ->label(__('messages.download_pdf'))
                    ->icon('heroicon-o-document-arrow-down')
                    ->url(function ($record) {
                        // Generate a signed URL to a download route
                        return route('tenant.exam-models.download-pdf', [
                            'model' => $record->id,
                        ]);
                    })
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('manage_questions')
                    ->label(__('messages.manage_questions'))
                    ->icon('heroicon-o-document-text')
                    ->modalHeading(__('messages.manage_model_questions'))
                    ->modalDescription(fn ($record) => __('messages.manage_questions_for_model', ['model' => $record->model_code]))
                    ->modalSubmitActionLabel(__('messages.save'))
                    ->form([
                        Forms\Components\Repeater::make('questions')
                            ->label(__('messages.questions'))
                            ->relationship('questions')
                            ->schema([
                                Forms\Components\Select::make('question_id')
                                    ->label(__('messages.question'))
                                    ->options(function () {
                                        // Get questions that match the exam's course
                                        $courseId = $this->getOwnerRecord()->course_id;
                                        return Question::whereHas('courseIdea', function (Builder $query) use ($courseId) {
                                            $query->where('course_id', $courseId);
                                        })->pluck('name', 'id');
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if ($state) {
                                            $question = Question::find($state);
                                            $hardness = $question ? $question->hardness : 1;
                                            
                                            // Set default marks based on hardness
                                            $defaultMarks = match ($hardness) {
                                                '1' => 2,
                                                '2' => 4,
                                                '3' => 6,
                                                default => 3,
                                            };
                                            
                                            $set('max_mark', $defaultMarks);
                                        }
                                    }),
                                Forms\Components\TextInput::make('max_mark')
                                    ->label(__('messages.max_mark'))
                                    ->numeric()
                                    ->required()
                                    ->minValue(1),
                                Forms\Components\Hidden::make('creator_id')
                                    ->default(fn () => auth()->id()),
                            ])
                            ->itemLabel(function (array $state): ?string {
                                if (isset($state['question_id'])) {
                                    $question = Question::find($state['question_id']);
                                    if ($question) {
                                        return $question->name . ' (' . ($state['max_mark'] ?? '0') . ' ' . __('messages.marks') . ')';
                                    }
                                }
                                
                                return null;
                            })
                            ->collapsible()
                            ->reorderable()
                            ->defaultItems(0)
                            ->addActionLabel(__('messages.add_question'))
                            ->columns(2),
                    ])
                    ->action(function (array $data, $record): void {
                        // The questions are managed through the form's repeater relationship
                        $this->notify('success', __('messages.questions_updated'));
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label(__('messages.delete_selected'))
                        ->successNotificationTitle(__('messages.exam_models_deleted')),
                ]),
            ]);
    }
}
