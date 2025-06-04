<?php

namespace App\Filament\Tenant\Resources\Academic;

use App\Filament\Tenant\Resources\Academic\BranchResources\Pages;
use App\Models\Tenant\Academic\Branch;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BranchResource extends Resource
{
    protected static ?string $model = Branch::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Academic';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('filament/navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament/navigation.branches');
    }

    public static function getPluralLabel(): string
    {
        return __('filament/navigation.branches');
    }

    public static function getLabel(): string
    {
        return __('filament/navigation.branches');
    }

   public static function getNavigationBadge(): ?string
   {
       return static::getModel()::count();
   }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('filament/fields.name'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Textarea::make('address')
                            ->label(__('filament/fields.address'))
                            ->nullable()
                            ->rows(3)
                            ->maxLength(255),

                        Forms\Components\TextInput::make('phone')
                            ->label(__('filament/fields.phone'))
                            ->tel()
                            ->nullable()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('link')
                            ->label(__('filament/fields.url'))
                            ->url()
                            ->nullable()
                            ->helperText(__('Google Maps or other location service link'))
                            ->maxLength(255),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('address')
                    ->label(__('Address'))
                    ->searchable()
                    ->limit(50)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('phone')
                    ->label(__('Phone Number'))
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('Updated At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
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
            'index' => Pages\ListBranches::route('/'),
            'create' => Pages\CreateBranch::route('/create'),
            'edit' => Pages\EditBranch::route('/{record}/edit'),
        ];
    }
}
