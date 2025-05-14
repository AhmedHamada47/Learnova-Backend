<?php

namespace App\Filament\Tenant\Resources\Users\StudentResources\Pages;
use App\Filament\Tenant\Resources\Users\StudentResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
