<?php

namespace App\Filament\Tenant\Resources\Question;

use App\Filament\Tenant\Resources\Question\Pages;
use App\Models\Tenant\Examination\Question;
use App\Enums\QuestionType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Support\Colors\Color;
use Illuminate\Database\Eloquent\Builder;

class QuestionResource extends Resource
{
    protected static ?string $model = Question::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?string $navigationGroup = 'Question Banks & Exams';

    public static function getNavigationGroup(): ?string
    {
        return __('filament/navigation.question_banks_exams');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament/navigation.question_bank');
    }

    public static function getLabel(): string
    {
        return __('question.question');
    }

    public static function getPluralLabel(): string
    {
        return __('question.question_bank');
    }

    protected static ?string $slug = 'question-bank';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('text')
                    ->label(__('question.text'))
                    ->limit(50)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 50) {
                            return null;
                        }
                        return $state;
                    })
                    ->description(fn (Question $record): string => match ($record->type) {
                        QuestionType::MultipleChoice->value => __('question.multiple_choice'),
                        QuestionType::TrueFalse->value => __('question.true_false'),
                        QuestionType::KeywordsEssay->value => __('question.keywords_essay'),
                        default => '',
                    })
                    ->searchable(),

                Tables\Columns\ImageColumn::make('image')
                    ->label(__('question.image'))
                    ->circular()
                    ->defaultImageUrl(fn (Question $record) => $record->getFirstMediaUrl('images') ?? null),

                Tables\Columns\TextColumn::make('courseIdea.course.name')
                    ->label(__('question.course'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('courseIdea.name')
                    ->label(__('question.course_idea'))
                    ->searchable(),

                Tables\Columns\TextColumn::make('hardness')
                    ->label(__('question.hardness'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        '1' => 'success',
                        '2' => 'warning',
                        '3' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        '1' => __('question.easy'),
                        '2' => __('question.medium'),
                        '3' => __('question.hard'),
                        default => $state,
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        QuestionType::MultipleChoice->value => __('question.multiple_choice'),
                        QuestionType::TrueFalse->value => __('question.true_false'),
                        QuestionType::KeywordsEssay->value => __('question.keywords_essay'),
                    ])
                    ->label(__('question.type')),

                Tables\Filters\SelectFilter::make('hardness')
                    ->options([
                        '1' => __('question.easy'),
                        '2' => __('question.medium'),
                        '3' => __('question.hard'),
                    ])
                    ->label(__('question.hardness')),

                Tables\Filters\SelectFilter::make('course_idea_id')
                    ->relationship('courseIdea', 'name')
                    ->searchable()
                    ->preload()
                    ->label(__('question.course_idea')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Form schema can be empty as we're using the Wizard in CreateQuestion page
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
            'view' => Pages\ViewQuestion::route('/{record}'),
        ];
    }
}
