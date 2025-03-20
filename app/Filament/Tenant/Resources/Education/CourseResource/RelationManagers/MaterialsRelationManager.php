<?php

namespace App\Filament\Tenant\Resources\Education\CourseResource\RelationManagers;

use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class MaterialsRelationManager extends RelationManager
{
    protected static string $relationship = 'materials';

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
                Forms\Components\Select::make('type')
                    ->options([
                        'youtube' => 'YouTube Video',
                        'pdf' => 'PDF Document',
                        'text' => 'Text Content',
                    ])
                    ->required()
                    ->reactive(),
                Forms\Components\Select::make('material_id')
                    ->label('Parent Material')
                    ->options(function (RelationManager $livewire) {
                        return $livewire->ownerRecord->materials()->pluck('name', 'id');
                    })
                    ->placeholder('No parent (Top level material)')
                    ->searchable(),
                Forms\Components\Textarea::make('description')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('external_url')
                    ->label('YouTube URL')
                    ->url()
                    ->visible(fn (callable $get) => $get('type') === 'youtube'),
                Forms\Components\TextInput::make('duration_in_seconds')
                    ->label('Duration (seconds)')
                    ->numeric()
                    ->visible(fn (callable $get) => $get('type') === 'youtube'),
                Forms\Components\FileUpload::make('pdf')
                    ->disk('public')
                    ->directory('course-materials')
                    ->acceptedFileTypes(['application/pdf'])
                    ->visible(fn (callable $get) => $get('type') === 'pdf'),
                Forms\Components\TextInput::make('number_of_pages')
                    ->label('Number of Pages')
                    ->numeric()
                    ->visible(fn (callable $get) => $get('type') === 'pdf'),
                Forms\Components\RichEditor::make('text')
                    ->columnSpanFull()
                    ->visible(fn (callable $get) => $get('type') === 'text'),
                Forms\Components\Select::make('user_id')
                    ->label('Created By')
                    ->options(User::all()->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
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
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'youtube' => 'YouTube',
                        'pdf' => 'PDF',
                        'text' => 'Text',
                        default => $state,
                    })
                    ->colors([
                        'danger' => 'youtube',
                        'primary' => 'pdf',
                        'success' => 'text',
                    ]),
                Tables\Columns\TextColumn::make('parentMaterial.name')
                    ->label('Parent Material'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'youtube' => 'YouTube Video',
                        'pdf' => 'PDF Document',
                        'text' => 'Text Content',
                    ]),
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Created By')
                    ->options(User::all()->pluck('name', 'id')),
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