<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\EducationCategoryResource\Pages;
use App\Filament\Tenant\Resources\Education\EducationCategoryResource\RelationManagers;
use App\Models\Tenant\Education\EducationCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EducationCategoryResource extends Resource
{
    protected static ?string $model = EducationCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Education Management';

    public static function getModelLabel(): string
    {
        return __('filament/education.education_category');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/education.education_categories');
    }

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('filament/education.education_categories');
    }

    public static function getNavigationGroup(): string
    {
        return __('filament/education.navigation_group');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label(__('filament/education.name'))
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('filament/education.name'))
                    ->searchable(),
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
                //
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
            RelationManagers\DepartmentsRelationManager::class,
            RelationManagers\LevelsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEducationCategories::route('/'),
            'create' => Pages\CreateEducationCategory::route('/create'),
            'view' => Pages\ViewEducationCategory::route('/{record}'),
            'edit' => Pages\EditEducationCategory::route('/{record}/edit'),
        ];
    }
}
