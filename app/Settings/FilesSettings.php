<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;
use Stancl\Tenancy\Contracts\Tenant;

class FilesSettings extends Settings
{
    public bool $have_custom_disk;
    public string $custom_disk_config;

    public static function group(): string
    {
        return 'files';
    }

}

