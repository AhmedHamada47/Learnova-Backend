<?php

use App\Enums\PaymentGatewayType;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.academy_name', 'اسم الأكاديمية');
    }
};
