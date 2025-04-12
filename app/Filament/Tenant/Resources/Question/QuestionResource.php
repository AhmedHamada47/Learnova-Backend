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

    protected static ?string $label = 'Question';

    protected static ?string $pluralLabel = 'Question Bank';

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
                    ->label('Question')
                    ->limit(50)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 50) {
                            return null;
                        }
                        return $state;
                    })
                    ->description(fn (Question $record): string => match ($record->type) {
                        QuestionType::MultipleChoice->value => 'Multiple Choice Question',
                        QuestionType::TrueFalse->value => 'True or False Question',
                        QuestionType::KeywordsEssay->value => 'Essay Question',
                        default => '',
                    })
                    ->searchable(),

                Tables\Columns\ImageColumn::make('image')
                    ->label('Image')
                    ->circular()
                    ->defaultImageUrl(fn (Question $record) => $record->getFirstMediaUrl('images') ?? null),

                Tables\Columns\TextColumn::make('courseIdea.course.name')
                    ->label('Material')
                    ->searchable(),

                Tables\Columns\TextColumn::make('courseIdea.name')
                    ->label('Study Part')
                    ->searchable(),

                Tables\Columns\TextColumn::make('hardness')
                    ->label('Difficulty Level')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        '1' => 'success',
                        '2' => 'warning',
                        '3' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        '1' => 'Easy',
                        '2' => 'Medium',
                        '3' => 'Hard',
                        default => $state,
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        QuestionType::MultipleChoice->value => 'Multiple Choice',
                        QuestionType::TrueFalse->value => 'True/False',
                        QuestionType::KeywordsEssay->value => 'Essay',
                    ])
                    ->label('Question Type'),

                Tables\Filters\SelectFilter::make('hardness')
                    ->options([
                        '1' => 'Easy',
                        '2' => 'Medium',
                        '3' => 'Hard',
                    ])
                    ->label('Difficulty Level'),

                Tables\Filters\SelectFilter::make('course_idea_id')
                    ->relationship('courseIdea', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Study Part'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                ])->label('Actions')->button(),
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
        ];
    }
}
