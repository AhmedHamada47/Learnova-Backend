<?php

namespace App\Filament\Tenant\Resources\Education\EducationDepartmentResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationDepartmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEducationDepartment extends ViewRecord
{
    protected static string $resource = EducationDepartmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}