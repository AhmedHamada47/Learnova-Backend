<?php

namespace App\Filament\Central\Pages;

use App\Settings\CentralSettings;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Pages\SettingsPage;

class Settings extends SettingsPage
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationGroup = 'System';
    protected static ?int $navigationSort = 100;

    protected static string $settings = CentralSettings::class;

    public static function getNavigationLabel(): string
    {
        return __('messages.settings');
    }
    public static function getNavigationGroup(): string
    {
        return __('messages.system');
    }

    public function getTitle(): string
    {
        return __('messages.settings');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make(__('messages.system_settings'))
                    ->schema([
                        TextInput::make('platform_name')
                            ->label(__('messages.platform_name'))
                            ->required()
                            ->helperText(__('messages.platform_name_help')),

                        TextInput::make('admin_email')
                            ->label(__('messages.admin_email'))
                            ->email()
                            ->required()
                            ->helperText(__('messages.admin_email_help')),
                    ])
                    ->columns(2),
            ]);
    }
}
