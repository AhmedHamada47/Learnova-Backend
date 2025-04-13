<?php

namespace App\Filament\Tenant\Resources\Education\CourseIdeaResource\RelationManagers;

use App\Enums\QuestionType;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('hardness')
                    ->required()
                    ->options([
                        '1' => 'Easy',
                        '2' => 'Medium',
                        '3' => 'Hard',
                    ]),
                Forms\Components\RichEditor::make('text')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\Select::make('type')
                    ->required()
                    ->options([
                        QuestionType::MultipleChoice->value => 'Multiple Choice',
                        QuestionType::TrueFalse->value => 'True/False',
                        QuestionType::KeywordsEssay->value => 'Essay with Keywords',
                    ])
                    ->reactive(),
                Forms\Components\RichEditor::make('explanation_text')
                    ->columnSpanFull(),
                Forms\Components\Select::make('user_id')
                    ->label('Created By')
                    ->options(User::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                // Note: Choices would typically be handled in a separate relation manager or repeater,
                // but are omitted here for simplicity. In a complete implementation, you'd add a 
                // repeater for choices when type is MultipleChoice or TrueFalse.
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('hardness')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        '1' => 'success',
                        '2' => 'warning',
                        '3' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('type')
                    ->badge(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('hardness')
                    ->options([
                        '1' => 'Easy',
                        '2' => 'Medium',
                        '3' => 'Hard',
                    ]),
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        QuestionType::MultipleChoice->value => 'Multiple Choice',
                        QuestionType::TrueFalse->value => 'True/False',
                        QuestionType::KeywordsEssay->value => 'Essay with Keywords',
                    ]),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}