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
    protected static ?string $navigationLabel = 'Settings';
    protected static ?string $title = 'Settings';
    protected static ?string $navigationGroup = 'System';
    protected static ?int $navigationSort = 100;

    protected static string $settings = CentralSettings::class;

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('System Settings')
                    ->schema([
                        TextInput::make('platform_name')
                            ->label('Platform Name')
                            ->required()
                            ->helperText('The name of the central administration platform'),

                        TextInput::make('admin_email')
                            ->label('Admin Email')
                            ->email()
                            ->required()
                            ->helperText('System administrator email for notifications'),
                    ])
                    ->columns(2),
            ]);
    }
}
