<?php

namespace App\Filament\Tenant\Resources\Question\Pages;

use App\Filament\Tenant\Resources\Question\QuestionResource;
use App\Enums\QuestionType;
use App\Models\Tenant\Examination\Choice;
use Filament\Forms;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Filament\Forms\Set;
use Illuminate\Support\Str;

class CreateQuestion extends CreateRecord
{
    use CreateRecord\Concerns\HasWizard;

    protected static string $resource = QuestionResource::class;

    protected function getSteps(): array
    {
        return [
            // Step 1: Select the question type
            Step::make(__('question.type_selection'))
                ->icon('heroicon-o-question-mark-circle')
                ->schema([
                    Forms\Components\Radio::make('type')
                        ->label(__('question.type'))
                        ->required()
                        ->options([
                            QuestionType::MultipleChoice->value => __('question.multiple_choice'),
                            QuestionType::TrueFalse->value => __('question.true_false'),
                            QuestionType::KeywordsEssay->value => __('question.keywords_essay'),
                        ])
                        ->descriptions([
                            QuestionType::MultipleChoice->value => __('question.multiple_choice_desc'),
                            QuestionType::TrueFalse->value => __('question.true_false_desc'),
                            QuestionType::KeywordsEssay->value => __('question.keywords_essay_desc'),
                        ])
                        ->default(QuestionType::MultipleChoice->value)
                ]),

            // Step 2: Enter basic question information
            Step::make(__('question.basic_info'))
                ->icon('heroicon-o-information-circle')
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
                        ])
                        ->default('2'),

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

            // Step 3: Question type specific fields (Multiple Choice)
            Step::make(__('question.multiple_choice_options'))
                ->icon('heroicon-o-list-bullet')
                ->visible(fn (callable $get) => $get('type') === QuestionType::MultipleChoice->value)
                ->schema([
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
                                ])
                                ->columns(1)
                                ->required()
                                ->minItems(2)
                                ->maxItems(6)
                                ->defaultItems(4)
                                ->itemLabel(fn (array $state): ?string => isset($state['text']) && !empty($state['text']) ? Str::limit(strip_tags($state['text']), 30) : null),
                        ]),
                    Forms\Components\Placeholder::make('choices_validation')
                        ->content(new HtmlString('<div x-data="{
                            validate() {
                                const choices = $wire.$form.get(\'choices\') || [];
                                const hasCorrectAnswer = choices.some(choice => choice.is_correct);
                                if (!hasCorrectAnswer) {
                                    $dispatch(\'open-wizard-step\', { step: 2 });
                                    $wire.$wire.dispatchFormEvent(\'error\', {
                                        message: \'' . __('question.correct_answer_required') . '\'
                                    });
                                    return false;
                                }
                                return true;
                            }
                        }" x-on:wizard-next-step.window="if ($event.detail.currentStep === 2) { if (!validate()) { $event.preventDefault(); } }"></div>'))
                ]),

            // Step 3: Question type specific fields (True/False)
            Step::make(__('question.true_false_options'))
                ->icon('heroicon-o-check-circle')
                ->visible(fn (callable $get) => $get('type') === QuestionType::TrueFalse->value)
                ->schema([
                    Forms\Components\Section::make(__('question.options'))
                        ->schema([
                            Forms\Components\Radio::make('tf_correct_answer')
                                ->label(__('question.correct_answer'))
                                ->options([
                                    'true' => __('question.true'),
                                    'false' => __('question.false'),
                                ])
                                ->required()
                                ->default('true'),
                        ]),
                ]),

            // Step 3: Question type specific fields (Keywords Essay)
            Step::make(__('question.keywords_essay_options'))
                ->icon('heroicon-o-document-text')
                ->visible(fn (callable $get) => $get('type') === QuestionType::KeywordsEssay->value)
                ->schema([
                    Forms\Components\Section::make(__('question.keywords'))
                        ->schema([
                            Forms\Components\TagsInput::make('keywords')
                                ->label(__('question.keywords'))
                                ->helperText(__('question.keywords_help'))
                                ->required()
                                ->columnSpanFull(),
                        ]),
                ]),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Set the user_id to the current user
        $data['user_id'] = auth()->id();

        // Handle the different question types
        if ($data['type'] === QuestionType::MultipleChoice->value) {
            // Check if exactly one choice is marked as correct
            if (isset($data['choices'])) {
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
        } elseif ($data['type'] === QuestionType::TrueFalse->value) {
            // For true/false questions, we'll create the choices in the afterCreate method
            $data['choices'] = [
                [
                    'text' => __('question.true'),
                    'is_correct' => $data['tf_correct_answer'] === 'true',
                    'order' => 1,
                ],
                [
                    'text' => __('question.false'),
                    'is_correct' => $data['tf_correct_answer'] === 'false',
                    'order' => 2,
                ],
            ];

            // Remove temporary data
            unset($data['tf_correct_answer']);

        } elseif ($data['type'] === QuestionType::KeywordsEssay->value) {
            // For essay questions with keywords, set the extra_info field
            $data['extra_info'] = [
                'keywords' => $data['keywords'] ?? [],
            ];

            // Remove temporary data
            unset($data['keywords']);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->record;

        // Handle file uploads for the question image
        if (isset($this->data['images']) && $this->data['images']) {
            $record->addMediaFromDisk($this->data['images'], 'tenant_assets')
                ->toMediaCollection('images');
        }

        // Handle creation of choices for multiple choice questions
        if ($record->type === QuestionType::MultipleChoice->value && isset($this->data['choices'])) {
            foreach ($this->data['choices'] as $choiceData) {
                $record->choices()->create([
                    'text' => $choiceData['text'],
                    'is_correct' => $choiceData['is_correct'],
                    'order' => $choiceData['order'],
                ]);
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
