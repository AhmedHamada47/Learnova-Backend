<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\CourseResource\Pages;
use App\Filament\Tenant\Resources\Education\CourseResource\RelationManagers;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Education\EducationDepartment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';
    protected static ?string $navigationGroup = 'Education';
    protected static ?int $navigationSort = 50;

    public static function getModelLabel(): string
    {
        return __('Course');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Courses');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('id')
                    ->default(fn() => Str::uuid()->toString())
                    ->dehydrated(fn ($state, $record) => $record === null),
                Forms\Components\Section::make('Course Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->required()
                            ->maxLength(20),
                        Forms\Components\ColorPicker::make('color')
                            ->required(),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make('Category and Department')
                    ->schema([
                        Forms\Components\Select::make('educational_level_id')
                            ->label('Level')
                            ->options(EducationLevel::all()->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('educational_department_id')
                            ->label('Department')
                            ->options(EducationDepartment::all()->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make('Course Icon')
                    ->schema([
                        Forms\Components\FileUpload::make('icon')
                            ->disk('public')
                            ->directory('course-icons')
                            ->image()
                            ->imageResizeMode('cover')
                            ->imageCropAspectRatio('1:1')
                            ->imageResizeTargetWidth('200')
                            ->imageResizeTargetHeight('200'),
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
                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\ColorColumn::make('color'),
                Tables\Columns\TextColumn::make('educationLevel.name')
                    ->label('Level')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('educationDepartment.name')
                    ->label('Department')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('materials_count')
                    ->counts('materials')
                    ->label('Materials'),
                Tables\Columns\TextColumn::make('ideas_count')
                    ->counts('ideas')
                    ->label('Ideas'),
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
                Tables\Filters\SelectFilter::make('educational_level_id')
                    ->label('Level')
                    ->options(EducationLevel::all()->pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('educational_department_id')
                    ->label('Department')
                    ->options(EducationDepartment::all()->pluck('name', 'id')),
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
            \App\Filament\Tenant\Resources\Education\CourseResource\RelationManagers\MaterialsRelationManager::class,
            \App\Filament\Tenant\Resources\Education\CourseResource\RelationManagers\IdeasRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourses::route('/'),
            'create' => Pages\CreateCourse::route('/create'),
            'edit' => Pages\EditCourse::route('/{record}/edit'),
        ];
    }
}