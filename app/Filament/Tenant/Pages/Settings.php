<?php

namespace App\Filament\Tenant\Pages;

use App\Settings\FilesSettings;
use App\Settings\GeneralSettings;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Pages\SettingsPage;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;

class Settings extends SettingsPage
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'System';
    protected static ?int $navigationSort = 100;

    protected static string $settings = GeneralSettings::class;

    public static function getNavigationGroup(): ?string
    {
        return __('filament/navigation.system');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament/general.settings');
    }

    public function getTitle(): string
    {
        return __('filament/general.settings');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Tabs::make('Settings')
                    ->tabs([
                        Tab::make(__('messages.general_settings'))
                            ->schema([
                                Section::make(__('messages.general_settings'))
                                    ->schema([
                                        TextInput::make('academy_name')
                                            ->label(__('messages.academy_name'))
                                            ->required(),
                                    ])
                                    ->columns(1),
                            ]),

                        Tab::make(__('messages.files_settings'))
                            ->schema([
                                Section::make(__('messages.files_settings'))
                                    ->schema([
                                        Toggle::make('have_custom_disk')
                                            ->label(__('messages.custom_disk'))
                                            ->reactive(),

                                        TextInput::make('custom_disk_config')
                                            ->label(__('messages.custom_disk_config'))
                                            ->visible(fn ($get) => $get('have_custom_disk')),
                                    ])
                                    ->columns(1),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function getFormModel(): string
    {
        if (request()->tab === 'files') {
            return FilesSettings::class;
        }

        return static::$settings;
    }
}
