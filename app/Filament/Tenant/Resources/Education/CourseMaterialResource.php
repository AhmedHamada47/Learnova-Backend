<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\CourseMaterialResource\Pages;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CourseMaterialResource extends Resource
{
    protected static ?string $model = CourseMaterial::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Education';
    protected static ?int $navigationSort = 60;

    public static function getModelLabel(): string
    {
        return __('Course Material');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Course Materials');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('id')
                    ->default(fn() => Str::uuid()->toString())
                    ->dehydrated(fn ($state, $record) => $record === null),
                
                Forms\Components\Section::make('Basic Information')
                    ->schema([
                        Forms\Components\Select::make('course_id')
                            ->label('Course')
                            ->options(Course::all()->pluck('name', 'id'))
                            ->required()
                            ->searchable(),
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
                            ->options(fn () => CourseMaterial::all()->pluck('name', 'id'))
                            ->placeholder('No parent (Top level material)')
                            ->searchable(),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make('Material Content')
                    ->schema([
                        Forms\Components\Textarea::make('description')
                            ->columnSpanFull(),
                        
                        // YouTube video fields
                        Forms\Components\TextInput::make('external_url')
                            ->label('YouTube URL')
                            ->url()
                            ->visible(fn (callable $get) => $get('type') === 'youtube'),
                        Forms\Components\TextInput::make('duration_in_seconds')
                            ->label('Duration (seconds)')
                            ->numeric()
                            ->visible(fn (callable $get) => $get('type') === 'youtube'),
                        
                        // PDF document fields
                        Forms\Components\FileUpload::make('pdf')
                            ->disk('public')
                            ->directory('course-materials')
                            ->acceptedFileTypes(['application/pdf'])
                            ->visible(fn (callable $get) => $get('type') === 'pdf'),
                        Forms\Components\TextInput::make('number_of_pages')
                            ->label('Number of Pages')
                            ->numeric()
                            ->visible(fn (callable $get) => $get('type') === 'pdf'),
                        
                        // Text content field
                        Forms\Components\RichEditor::make('text')
                            ->columnSpanFull()
                            ->visible(fn (callable $get) => $get('type') === 'text'),
                        
                        Forms\Components\Select::make('user_id')
                            ->label('Created By')
                            ->options(User::all()->pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('course.name')
                    ->label('Course')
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
                Tables\Columns\TextColumn::make('ideas_count')
                    ->counts('ideas')
                    ->label('Ideas'),
                Tables\Columns\TextColumn::make('childMaterials_count')
                    ->counts('childMaterials')
                    ->label('Child Materials'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('course_id')
                    ->label('Course')
                    ->options(Course::all()->pluck('name', 'id')),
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
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourseMaterials::route('/'),
            'create' => Pages\CreateCourseMaterial::route('/create'),
            'edit' => Pages\EditCourseMaterial::route('/{record}/edit'),
        ];
    }
}