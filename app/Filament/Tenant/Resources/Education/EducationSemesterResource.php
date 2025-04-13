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
    
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\DatePicker::make('start_date')
                    ->required(),
                Forms\Components\DatePicker::make('end_date')
                    ->required()
                    ->afterOrEqual('start_date'),
                Forms\Components\Toggle::make('active')
                    ->default(false),
                Forms\Components\Select::make('user_id')
                    ->label('Created By')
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
                    ->searchable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->date()
                    ->sortable(),
                Tables\Columns\IconColumn::make('active')
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Created By')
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
                Tables\Filters\SelectFilter::make('active')
                    ->options([
                        true => 'Active',
                        false => 'Inactive',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('toggleActive')
                    ->label(fn (EducationSemester $record): string => $record->active ? 'Deactivate' : 'Activate')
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
                    Tables\Actions\DeleteBulkAction::make(),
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