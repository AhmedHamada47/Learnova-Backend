<?php

namespace App\Filament\Tenant\Resources\Education\EducationLevelResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationLevelResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEducationLevel extends ViewRecord
{
    protected static string $resource = EducationLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}