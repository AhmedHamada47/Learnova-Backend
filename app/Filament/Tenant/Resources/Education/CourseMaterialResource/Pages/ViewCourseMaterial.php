<?php

namespace App\Filament\Tenant\Resources\Education\CourseMaterialResource\Pages;

use App\Filament\Tenant\Resources\Education\CourseMaterialResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewCourseMaterial extends ViewRecord
{
    protected static string $resource = CourseMaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}