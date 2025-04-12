<?php

namespace App\Filament\Tenant\Resources\Question;

use App\Models\Tenant\Examination\Question;
use App\Enums\QuestionType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\FileUpload;

class QuestionResource extends Resource
{
    protected static ?string $model = Question::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?string $navigationGroup = 'Examination';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Question Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Select::make('hardness')
                            ->options([
                                '1' => 'Easy (1)',
                                '2' => 'Medium (2)',
                                '3' => 'Hard (3)',
                            ])
                            ->required(),

                        Forms\Components\Select::make('course_idea_id')
                            ->relationship('courseIdea', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Select::make('user_id')
                            ->relationship('user', 'name')
                            ->default(auth()->id())
                            ->required(),

                        Forms\Components\Textarea::make('text')
                            ->required()
                            ->columnSpanFull(),

                        Forms\Components\Select::make('type')
                            ->options([
                                QuestionType::MultipleChoice->value => 'Multiple Choice',
                                QuestionType::TrueFalse->value => 'True/False',
                                QuestionType::KeywordsEssay->value => 'Essay (Keywords)',
                            ])
                            ->required()
                            ->live(),

                        Forms\Components\Textarea::make('explanation_text')
                            ->columnSpanFull(),

                        FileUpload::make('image')
                            ->directory('questions')
                            ->visibility('private')
                            ->image(),

                        Forms\Components\KeyValue::make('extra_info')
                            ->visible(fn (Forms\Get $get) => $get('type') === QuestionType::KeywordsEssay->value)
                            ->addActionLabel('Add Keyword')
                            ->keyLabel('Keyword')
                            ->valueLabel('Description')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Choices')
                    ->schema([
                        Forms\Components\Repeater::make('choices')
                            ->relationship()
                            ->schema([
                                Forms\Components\TextInput::make('text')
                                    ->required(),

                                Forms\Components\Toggle::make('is_correct')
                                    ->required(),

                                Forms\Components\Hidden::make('order')
                                    ->default(function ($record) {
                                        return $record?->order ?? 1;
                                    }),
                            ])
                            ->defaultItems(4)
                            ->columnSpanFull()
                            ->reorderable()
                            ->visible(function (Forms\Get $get) {
                                return $get('type') !== QuestionType::KeywordsEssay->value;
                            })
                            ->columns(2)
                            ->rules([
                                function (Forms\Get $get) {
                                    return function (string $attribute, $value, \Closure $fail) use ($get) {
                                        $type = $get('type');

                                        if ($type === QuestionType::MultipleChoice->value || $type === QuestionType::TrueFalse->value) {
                                            if (empty($value)) {
                                                $fail("At least one choice is required for {$type} questions.");
                                                return;
                                            }

                                            // Check if at least one choice is marked as correct
                                            $hasCorrectChoice = false;
                                            foreach ($value as $choice) {
                                                if (isset($choice['is_correct']) && $choice['is_correct']) {
                                                    $hasCorrectChoice = true;
                                                    break;
                                                }
                                            }

                                            if (!$hasCorrectChoice) {
                                                $fail("At least one choice must be marked as correct.");
                                            }

                                            // For true/false, ensure exactly 2 choices
                                            if ($type === QuestionType::TrueFalse->value && count($value) !== 2) {
                                                $fail("True/False questions must have exactly 2 choices.");
                                            }
                                        }
                                    };
                                }
                            ]),
                    ])->visible(function (Forms\Get $get) {
                        return $get('type') !== QuestionType::KeywordsEssay->value;
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),

                Tables\Columns\TextColumn::make('hardness')
                    ->badge()
                    ->color(function (string $state): string {
                        return match ($state) {
                            '1' => 'success',
                            '2' => 'warning',
                            '3' => 'danger',
                            default => 'gray',
                        };
                    }),

                Tables\Columns\TextColumn::make('courseIdea.name')
                    ->searchable(),

                Tables\Columns\TextColumn::make('type')
                    ->badge(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        QuestionType::MultipleChoice->value => 'Multiple Choice',
                        QuestionType::TrueFalse->value => 'True/False',
                        QuestionType::KeywordsEssay->value => 'Essay (Keywords)',
                    ]),

                Tables\Filters\SelectFilter::make('hardness')
                    ->options([
                        '1' => 'Easy (1)',
                        '2' => 'Medium (2)',
                        '3' => 'Hard (3)',
                    ]),

                Tables\Filters\SelectFilter::make('course_idea_id')
                    ->relationship('courseIdea', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuestions::route('/'),
            'create' => Pages\CreateQuestion::route('/create'),
            'edit' => Pages\EditQuestion::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }
}
