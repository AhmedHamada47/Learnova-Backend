<?php

namespace App\Filament\Tenant\Resources\Education\CourseResource\RelationManagers;

use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class IdeasRelationManager extends RelationManager
{
    protected static string $relationship = 'ideas';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('id')
                    ->default(fn() => Str::uuid()->toString())
                    ->dehydrated(fn ($state, $record) => $record === null),
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('order')
                    ->label('Display Order')
                    ->numeric()
                    ->default(10)
                    ->required(),
                Forms\Components\Select::make('material_id')
                    ->label('Related Material')
                    ->options(function (RelationManager $livewire) {
                        return $livewire->ownerRecord->materials()->pluck('name', 'id');
                    })
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('user_id')
                    ->label('Created By')
                    ->options(User::all()->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\Section::make('Explanation Status')
                    ->schema([
                        Forms\Components\DateTimePicker::make('explained_at')
                            ->label('Explained Date/Time'),
                        Forms\Components\Select::make('explained_by')
                            ->label('Explained By')
                            ->options(User::all()->pluck('name', 'id'))
                            ->searchable(),
                        Forms\Components\Select::make('explained_in_semester_id')
                            ->label('Explained In Semester')
                            ->options(EducationSemester::all()->pluck('name', 'id'))
                            ->searchable(),
                    ])
                    ->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('order')
                    ->label('Display Order')
                    ->sortable(),
                Tables\Columns\TextColumn::make('material.name')
                    ->label('Related Material'),
                Tables\Columns\TextColumn::make('explained_at')
                    ->label('Explained')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Not explained yet'),
                Tables\Columns\TextColumn::make('explainedBy.name')
                    ->label('Explained By'),
                Tables\Columns\TextColumn::make('semester.name')
                    ->label('Semester'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('material_id')
                    ->label('Related Material')
                    ->options(function (RelationManager $livewire) {
                        return $livewire->ownerRecord->materials()->pluck('name', 'id');
                    }),
                Tables\Filters\SelectFilter::make('explained_in_semester_id')
                    ->label('Explained In Semester')
                    ->options(EducationSemester::all()->pluck('name', 'id')),
                Tables\Filters\TernaryFilter::make('is_explained')
                    ->label('Explanation Status')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('explained_at'),
                        false: fn ($query) => $query->whereNull('explained_at'),
                    ),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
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
}