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
    
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('educational_category_id')
                    ->label('Category')
                    ->options(EducationCategory::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('code')
                    ->required()
                    ->maxLength(255),
                Forms\Components\ColorPicker::make('color')
                    ->required(),
                Forms\Components\Select::make('moderator_id')
                    ->label('Moderator')
                    ->options(User::where('type', 'moderator')->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('code')
                    ->searchable(),
                Tables\Columns\ColorColumn::make('color'),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable(),
                Tables\Columns\TextColumn::make('moderator.name')
                    ->label('Moderator')
                    ->sortable(),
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
                Tables\Filters\SelectFilter::make('educational_category_id')
                    ->label('Category')
                    ->options(EducationCategory::pluck('name', 'id')),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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