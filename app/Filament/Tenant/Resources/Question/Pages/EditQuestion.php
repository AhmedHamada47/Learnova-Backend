<?php

namespace App\Filament\Tenant\Resources\Question\Pages;

use App\Filament\Tenant\Resources\Question\QuestionResource;
use App\Enums\QuestionType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class EditQuestion extends EditRecord
{
    protected static string $resource = QuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label(__('question.delete_question')),
        ];
    }

    public function getTitle(): string
    {
        return __('question.edit_question');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('question.type_info'))
                    ->schema([
                        Forms\Components\Placeholder::make('type_display')
                            ->label(__('question.type'))
                            ->content(function ($record) {
                                return match ($record->type) {
                                    QuestionType::MultipleChoice->value => __('question.multiple_choice'),
                                    QuestionType::TrueFalse->value => __('question.true_false'),
                                    QuestionType::KeywordsEssay->value => __('question.keywords_essay'),
                                    default => $record->type,
                                };
                            }),
                        Forms\Components\Hidden::make('type'),
                    ]),

                Forms\Components\Section::make(__('question.basic_info'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('question.name'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Textarea::make('text')
                            ->label(__('question.text'))
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\Select::make('hardness')
                            ->label(__('question.hardness'))
                            ->required()
                            ->options([
                                '1' => __('question.easy'),
                                '2' => __('question.medium'),
                                '3' => __('question.hard'),
                            ]),

                        Forms\Components\Select::make('course_idea_id')
                            ->label(__('question.course_idea'))
                            ->relationship('courseIdea', 'name')
                            ->preload()
                            ->searchable()
                            ->required(),

                        Forms\Components\Textarea::make('explanation_text')
                            ->label(__('question.explanation'))
                            ->helperText(__('question.explanation_help'))
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('images')
                            ->label(__('question.image'))
                            ->image()
                            ->disk('tenant_assets')
                            ->directory('question-images')
                            ->visibility('public')
                            ->columnSpanFull(),
                    ]),

                // Multiple Choice specific fields
                Forms\Components\Section::make(__('question.options'))
                    ->schema([
                        Forms\Components\Repeater::make('choices')
                            ->label(__('question.choices'))
                            ->schema([
                                Forms\Components\Textarea::make('text')
                                    ->label(__('question.choice_text'))
                                    ->required()
                                    ->columnSpanFull(),
                                Forms\Components\Toggle::make('is_correct')
                                    ->label(__('question.is_correct'))
                                    ->default(false),
                                Forms\Components\Hidden::make('order')
                                    ->default(fn (callable $get) => $get('../../choices') ? count($get('../../choices')) + 1 : 1),
                                Forms\Components\Hidden::make('id')
                                    ->dehydrated(fn ($state) => filled($state)),
                            ])
                            ->columns(1)
                            ->required()
                            ->minItems(2)
                            ->maxItems(6)
                            ->itemLabel(fn (array $state): ?string => isset($state['text']) && !empty($state['text']) ? Str::limit(strip_tags($state['text']), 30) : null)
                            ->columnSpanFull(),
                        Forms\Components\Placeholder::make('choices_validation')
                            ->content(new HtmlString('<div x-data="{
                                validate() {
                                    const choices = $wire.$form.get(\'choices\') || [];
                                    const hasCorrectAnswer = choices.some(choice => choice.is_correct);
                                    if (!hasCorrectAnswer) {
                                        $wire.$wire.dispatchFormEvent(\'error\', {
                                            message: \'' . __('question.correct_answer_required') . '\'
                                        });
                                        return false;
                                    }
                                    return true;
                                }
                            }" x-on:form-submit.window="if (!validate()) { $event.preventDefault(); }"></div>'))
                    ])
                    ->visible(fn ($record) => $record->type === QuestionType::MultipleChoice->value),

                // True/False specific fields
                Forms\Components\Section::make(__('question.options'))
                    ->schema([
                        Forms\Components\Radio::make('tf_correct_answer')
                            ->label(__('question.correct_answer'))
                            ->options([
                                'true' => __('question.true'),
                                'false' => __('question.false'),
                            ])
                            ->required(),
                    ])
                    ->visible(fn ($record) => $record->type === QuestionType::TrueFalse->value),

                // Keywords Essay specific fields
                Forms\Components\Section::make(__('question.keywords'))
                    ->schema([
                        Forms\Components\TagsInput::make('keywords')
                            ->label(__('question.keywords'))
                            ->helperText(__('question.keywords_help'))
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->visible(fn ($record) => $record->type === QuestionType::KeywordsEssay->value),
            ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // For KeywordsEssay questions, extract keywords from extra_info
        if ($data['type'] === QuestionType::KeywordsEssay->value && isset($data['extra_info']['keywords'])) {
            $data['keywords'] = $data['extra_info']['keywords'];
        }

        // For True/False questions, determine the correct answer
        if ($data['type'] === QuestionType::TrueFalse->value) {
            // We'll handle this in the afterFill method
        }

        return $data;
    }

    protected function afterFill(): void
    {
        // For True/False questions, set the correct answer based on choices
        if ($this->record->type === QuestionType::TrueFalse->value) {
            $trueChoice = $this->record->choices()->where('text', __('question.true'))->first();
            if ($trueChoice) {
                $this->data['tf_correct_answer'] = $trueChoice->is_correct ? 'true' : 'false';
            }
        }

        // For Multiple Choice questions, load existing choices
        if ($this->record->type === QuestionType::MultipleChoice->value) {
            $choices = $this->record->choices()->orderBy('order')->get();
            if ($choices->isNotEmpty()) {
                $this->data['choices'] = $choices->map(function($choice) {
                    return [
                        'id' => $choice->id,
                        'text' => $choice->text,
                        'is_correct' => $choice->is_correct,
                        'order' => $choice->order,
                    ];
                })->toArray();
            }
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Handle the different question types
        if ($data['type'] === QuestionType::TrueFalse->value) {
            // Update the True/False choices
            $trueIsCorrect = $data['tf_correct_answer'] === 'true';

            // Get existing choices if any
            $trueChoice = $this->record->choices()->where('text', __('question.true'))->first();
            $falseChoice = $this->record->choices()->where('text', __('question.false'))->first();

            if ($trueChoice) {
                $trueChoice->update(['is_correct' => $trueIsCorrect]);
            } else {
                $this->record->choices()->create([
                    'text' => __('question.true'),
                    'is_correct' => $trueIsCorrect,
                    'order' => 1,
                ]);
            }

            if ($falseChoice) {
                $falseChoice->update(['is_correct' => !$trueIsCorrect]);
            } else {
                $this->record->choices()->create([
                    'text' => __('question.false'),
                    'is_correct' => !$trueIsCorrect,
                    'order' => 2,
                ]);
            }

            // Remove temporary data
            unset($data['tf_correct_answer']);

        } elseif ($data['type'] === QuestionType::KeywordsEssay->value) {
            // Update the keywords in extra_info
            $data['extra_info'] = [
                'keywords' => $data['keywords'] ?? [],
            ];

            // Remove temporary data
            unset($data['keywords']);
        } elseif ($data['type'] === QuestionType::MultipleChoice->value && isset($data['choices'])) {
            // Validate that exactly one choice is marked as correct
            $correctCount = 0;
            foreach ($data['choices'] as $choice) {
                if (isset($choice['is_correct']) && $choice['is_correct']) {
                    $correctCount++;
                }
            }

            if ($correctCount === 0) {
                $this->addError('choices', __('question.one_correct_answer_required'));
                $this->halt();
            } elseif ($correctCount > 1) {
                $this->addError('choices', __('question.only_one_correct_answer'));
                $this->halt();
            }
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->record;

        // Handle file uploads for the question image
        if (isset($this->data['images']) && $this->data['images']) {
            // Clear existing media first to ensure only one image is associated
            $record->clearMediaCollection('images');

            // Add the new image
            $record->addMediaFromDisk($this->data['images'], 'tenant_assets')
                ->toMediaCollection('images');
        }

        // Handle Multiple Choice question choices
        if ($record->type === QuestionType::MultipleChoice->value && isset($this->data['choices'])) {
            // Get existing choice IDs
            $existingChoiceIds = $record->choices()->pluck('id')->toArray();
            $updatedChoiceIds = [];

            // Update or create choices
            foreach ($this->data['choices'] as $index => $choiceData) {
                if (!empty($choiceData['id'])) {
                    // Update existing choice
                    $choice = $record->choices()->find($choiceData['id']);
                    if ($choice) {
                        $choice->update([
                            'text' => $choiceData['text'],
                            'is_correct' => $choiceData['is_correct'],
                            'order' => $index + 1,
                        ]);
                        $updatedChoiceIds[] = $choice->id;
                    }
                } else {
                    // Create new choice
                    $choice = $record->choices()->create([
                        'text' => $choiceData['text'],
                        'is_correct' => $choiceData['is_correct'],
                        'order' => $index + 1,
                    ]);
                    $updatedChoiceIds[] = $choice->id;
                }
            }

            // Delete choices that weren't updated
            $choicesToDelete = array_diff($existingChoiceIds, $updatedChoiceIds);
            if (!empty($choicesToDelete)) {
                $record->choices()->whereIn('id', $choicesToDelete)->delete();
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
