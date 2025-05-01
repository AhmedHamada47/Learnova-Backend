<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\CourseResource\Pages;
use App\Filament\Tenant\Resources\Education\CourseResource\RelationManagers;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Education\EducationLevel;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Education Management';

    public static function getModelLabel(): string
    {
        return __('filament/education.course');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/education.courses');
    }

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('filament/education.courses');
    }

    public static function getNavigationGroup(): string
    {
        return __('filament/education.navigation_group');
    }
    
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label(__('filament/education.name'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('code')
                    ->label(__('filament/education.code'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\ColorPicker::make('color')
                    ->label(__('filament/education.color'))
                    ->required(),
                Forms\Components\Select::make('educational_level_id')
                    ->label(__('filament/education.level'))
                    ->options(EducationLevel::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('educational_department_id')
                    ->label(__('filament/education.department'))
                    ->options(EducationDepartment::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\FileUpload::make('images')
                    ->label(__('filament/education.images'))
                    ->directory('courses')
                    ->image()
                    ->imageResizeMode('cover')
                    ->imageCropAspectRatio('16:9')
                    ->imageResizeTargetWidth('1920')
                    ->imageResizeTargetHeight('1080'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('images')
                    ->label(__('filament/education.images'))
                    ->circular(),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('filament/education.name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('code')
                    ->label(__('filament/education.code'))
                    ->searchable(),
                Tables\Columns\ColorColumn::make('color')
                    ->label(__('filament/education.color')),
                Tables\Columns\TextColumn::make('educationLevel.name')
                    ->label(__('filament/education.level'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('department.name')
                    ->label(__('filament/education.department'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('filament/education.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('filament/education.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('educational_level_id')
                    ->label(__('filament/education.level'))
                    ->options(EducationLevel::pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('educational_department_id')
                    ->label(__('filament/education.department'))
                    ->options(EducationDepartment::pluck('name', 'id')),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label(__('filament/education.edit'))
                    ->icon('heroicon-o-pencil')
                    ->button()
                    ->color('warning'),
                Tables\Actions\DeleteAction::make()
                    ->label(__('filament/education.delete'))
                    ->icon('heroicon-o-trash')
                    ->button()
                    ->color('danger')
                    ->requiresConfirmation(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label(__('filament/education.delete')),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\IdeasRelationManager::class,
            RelationManagers\MaterialsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourses::route('/'),
            'create' => Pages\CreateCourse::route('/create'),
            'view' => Pages\ViewCourse::route('/{record}'),
            'edit' => Pages\EditCourse::route('/{record}/edit'),
        ];
    }
}