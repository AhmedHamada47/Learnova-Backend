<?php

namespace App\Filament\Tenant\Resources\Academic\ClassroomResource\pages;

use App\Filament\Tenant\Resources\Academic\ClassroomResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateClassroom extends CreateRecord
{
    protected static string $resource = ClassroomResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
