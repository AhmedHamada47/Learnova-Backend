<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\EducationSemesterResource\Pages;
use App\Filament\Tenant\Resources\Education\EducationSemesterResource\RelationManagers;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EducationSemesterResource extends Resource
{
    protected static ?string $model = EducationSemester::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar';

    protected static ?string $navigationGroup = 'Education Management';

    public static function getModelLabel(): string
    {
        return __('filament/education.education_semester');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/education.education_semesters');
    }

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('filament/education.education_semesters');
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
                Forms\Components\DatePicker::make('start_date')
                    ->label(__('filament/education.start_date'))
                    ->required(),
                Forms\Components\DatePicker::make('end_date')
                    ->label(__('filament/education.end_date'))
                    ->required()
                    ->afterOrEqual('start_date'),
                Forms\Components\Toggle::make('active')
                    ->label(__('filament/education.active'))
                    ->default(false),
                Forms\Components\Select::make('user_id')
                    ->label(__('filament/education.created_by'))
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
                Tables\Columns\TextColumn::make('start_date')
                    ->label(__('filament/education.start_date'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->label(__('filament/education.end_date'))
                    ->date()
                    ->sortable(),
                Tables\Columns\IconColumn::make('active')
                    ->label(__('filament/education.active'))
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('filament/education.created_by'))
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
                Tables\Filters\SelectFilter::make('active')
                    ->label(__('filament/education.active'))
                    ->options([
                        true => __('filament/education.active_yes'),
                        false => __('filament/education.active_no'),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label(__('filament/education.view')),
                Tables\Actions\EditAction::make()
                    ->label(__('filament/education.edit')),
                Tables\Actions\Action::make('toggleActive')
                    ->label(fn (EducationSemester $record): string => $record->active ? __('filament/education.deactivate') : __('filament/education.activate'))
                    ->icon(fn (EducationSemester $record): string => $record->active ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle')
                    ->color(fn (EducationSemester $record): string => $record->active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (EducationSemester $record): void {
                        // If activating this semester, deactivate all other semesters first
                        if (!$record->active) {
                            EducationSemester::where('active', true)->update(['active' => false]);
                        }
                        
                        $record->active = !$record->active;
                        $record->save();
                    }),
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
            RelationManagers\CourseIdeasRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEducationSemesters::route('/'),
            'create' => Pages\CreateEducationSemester::route('/create'),
            'view' => Pages\ViewEducationSemester::route('/{record}'),
            'edit' => Pages\EditEducationSemester::route('/{record}/edit'),
        ];
    }
}