<?php

namespace App\Filament\Central\Resources;

use App\Filament\Central\Resources\TenantResource\Pages;
use App\Models\Central\Tenant;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationLabel = 'Tenants';
    protected static ?string $navigationGroup = 'Administration';
    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('messages.tenants');
    }
    public static function getNavigationPluralLabel(): string
    {
        return __('messages.tenants');
    }
    public static function getNavigationGroup(): ?string
    {
        return __('messages.administration');
    }
    public static function getModelLabel(): string
    {
        return __('messages.tenant');
    }

    public static function getPluralModelLabel(): string
    {
        return __('messages.tenants');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('messages.tenant_info'))
                    ->schema([
                        Forms\Components\TextInput::make('id')
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn ($record) => $record !== null),
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label(__('messages.name')),
                    ])->columns(2),

                Forms\Components\Section::make(__('messages.domains'))
                    ->schema([
                        Forms\Components\Repeater::make('domains')
                            ->relationship()
                            ->schema([
                                Forms\Components\TextInput::make('domain')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255)
                                    ->label(__('messages.domain')),
                                Forms\Components\Select::make('type')
                                    ->options([
                                        'frontend' => __('messages.frontend'),
                                        'backend' => __('messages.backend'),
                                    ])
                                    ->default('frontend')
                                    ->required()
                                    ->label(__('messages.type')),
                            ])
                            ->columns(2),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->searchable()
                    ->sortable()
                    ->label('ID'),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->label(__('messages.name')),
                Tables\Columns\TextColumn::make('domains.domain')
                    ->listWithLineBreaks()
                    ->searchable()
                    ->label(__('messages.domains')),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->label(__('messages.created_at')),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label(__('messages.edit')),
                Tables\Actions\DeleteAction::make()->label(__('messages.delete')),
                Tables\Actions\Action::make('visit')
                    ->label(__('messages.visit'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Tenant $record) => 'http://' . $record->domains->first()?->domain ?? '')
                    ->openUrlInNewTab()
                    ->visible(fn (Tenant $record) => $record->domains->isNotEmpty()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label(__('messages.delete_selected')),
                ]),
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
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
        ];
    }
}
