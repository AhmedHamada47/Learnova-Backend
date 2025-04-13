<?php

namespace App\Filament\Tenant\Resources\Education\CourseResource\RelationManagers;

use App\Enums\CourseMaterialType;
use App\Models\Tenant\Users\User;
use App\Models\Tenant\Education\CourseIdea;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MaterialsRelationManager extends RelationManager
{
    protected static string $relationship = 'materials';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('type')
                    ->required()
                    ->options([
                        CourseMaterialType::YoutubeVideo->value => 'YouTube Video',
                        CourseMaterialType::Pdf->value => 'PDF',
                        CourseMaterialType::Audio->value => 'Audio',
                        CourseMaterialType::Text->value => 'Text',
                        CourseMaterialType::Image->value => 'Image',
                    ])
                    ->reactive(),
                Forms\Components\Textarea::make('description')
                    ->maxLength(65535)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('text')
                    ->maxLength(65535)
                    ->columnSpanFull()
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::Text->value),
                Forms\Components\TextInput::make('duration_in_seconds')
                    ->numeric()
                    ->visible(fn (callable $get) => in_array($get('type'), [
                        CourseMaterialType::YoutubeVideo->value,
                        CourseMaterialType::Audio->value,
                    ])),
                Forms\Components\TextInput::make('number_of_pages')
                    ->numeric()
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::Pdf->value),
                Forms\Components\TextInput::make('external_url')
                    ->url()
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::YoutubeVideo->value),
                Forms\Components\Select::make('user_id')
                    ->label('Created By')
                    ->options(User::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('course_idea_id')
                    ->label('Course Idea')
                    ->options(function (RelationManager $livewire): array {
                        return CourseIdea::where('course_id', $livewire->ownerRecord->id)
                            ->pluck('name', 'id')
                            ->toArray();
                    })
                    ->searchable(),
                Forms\Components\SpatieMediaLibraryFileUpload::make('documents')
                    ->collection('documents')
                    ->acceptedFileTypes(['application/pdf'])
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::Pdf->value),
                Forms\Components\SpatieMediaLibraryFileUpload::make('images')
                    ->collection('images')
                    ->image()
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::Image->value),
                Forms\Components\SpatieMediaLibraryFileUpload::make('Audios')
                    ->collection('Audios')
                    ->acceptedFileTypes(['audio/x-wav', 'audio/mpeg', 'audio/ogg', 'audio/wav', 'audio/mpeg3', 'audio/mp3'])
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::Audio->value),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        CourseMaterialType::YoutubeVideo->value => 'danger',
                        CourseMaterialType::Pdf->value => 'warning',
                        CourseMaterialType::Audio->value => 'success',
                        CourseMaterialType::Text->value => 'info',
                        CourseMaterialType::Image->value => 'primary',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('courseIdea.name')
                    ->label('Course Idea'),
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
                        CourseMaterialType::YoutubeVideo->value => 'YouTube Video',
                        CourseMaterialType::Pdf->value => 'PDF',
                        CourseMaterialType::Audio->value => 'Audio',
                        CourseMaterialType::Text->value => 'Text',
                        CourseMaterialType::Image->value => 'Image',
                    ]),
                Tables\Filters\SelectFilter::make('course_idea_id')
                    ->label('Course Idea')
                    ->options(function (RelationManager $livewire): array {
                        return CourseIdea::where('course_id', $livewire->ownerRecord->id)
                            ->pluck('name', 'id')
                            ->toArray();
                    }),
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