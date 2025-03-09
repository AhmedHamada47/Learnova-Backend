<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('central.platform_name', 'Central Administration');
        $this->migrator->add('central.admin_email', 'admin@example.com');
    }

    public function down(): void
    {
        $this->migrator->delete('central.platform_name');
        $this->migrator->delete('central.admin_email');
    }
};
