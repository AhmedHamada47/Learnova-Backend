<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class CentralSettings extends Settings
{
    public string $platform_name;
    public string $admin_email;

    public static function group(): string
    {
        return 'central';
    }

    public static function defaultSettings(): array
    {
        return [
            'platform_name' => 'Central Administration',
            'admin_email' => 'admin@example.com',
        ];
    }
}
