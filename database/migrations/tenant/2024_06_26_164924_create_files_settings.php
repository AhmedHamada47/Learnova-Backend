<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('files.have_custom_disk', false);
        $this->migrator->add('files.custom_disk_config', json_encode([
            'driver' => 's3',
            'key' => config('filesystems.disks.custom_disk.key'),
            'secret' => config('filesystems.disks.custom_disk.secret'),
            'region' => config('filesystems.disks.custom_disk.region'),
            'bucket' => config('filesystems.disks.custom_disk.bucket'),
            'endpoint' => config('filesystems.disks.custom_disk.endpoint'),
        ]));
    }
};
