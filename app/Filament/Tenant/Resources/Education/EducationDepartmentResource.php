<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\EducationDepartmentResource\Pages;
use App\Filament\Tenant\Resources\Education\EducationDepartmentResource\RelationManagers;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EducationDepartmentResource extends Resource
{
    protected static ?string $model = EducationDepartment::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    protected static ?string $navigationGroup = 'Education Management';

    public static function getModelLabel(): string
    {
        return __('filament/education.education_department');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/education.education_departments');
    }

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('filament/education.education_departments');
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
                Forms\Components\Select::make('educational_category_id')
                    ->label(__('filament/education.category'))
                    ->options(EducationCategory::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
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
                Forms\Components\Select::make('moderator_id')
                    ->label(__('filament/education.moderator'))
                    ->options(User::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('filament/education.name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('code')
                    ->label(__('filament/education.code'))
                    ->searchable(),
                Tables\Columns\ColorColumn::make('color')
                    ->label(__('filament/education.color')),
                Tables\Columns\TextColumn::make('category.name')
                    ->label(__('filament/education.category'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('moderator.name')
                    ->label(__('filament/education.moderator'))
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
                Tables\Filters\SelectFilter::make('educational_category_id')
                    ->label(__('filament/education.category'))
                    ->options(EducationCategory::pluck('name', 'id')),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->label(__('filament/education.view'))
                        ->icon('heroicon-o-eye'),
                    Tables\Actions\EditAction::make()
                        ->label(__('filament/education.edit'))
                        ->icon('heroicon-o-pencil'),
                    Tables\Actions\DeleteAction::make()
                        ->label(__('filament/education.delete'))
                        ->icon('heroicon-o-trash')
                        ->requiresConfirmation(),
                ])
                ->tooltip(__('filament/education.actions'))
                ->icon('heroicon-m-ellipsis-vertical')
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
            RelationManagers\CoursesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEducationDepartments::route('/'),
            'create' => Pages\CreateEducationDepartment::route('/create'),
            'view' => Pages\ViewEducationDepartment::route('/{record}'),
            'edit' => Pages\EditEducationDepartment::route('/{record}/edit'),
        ];
    }
}