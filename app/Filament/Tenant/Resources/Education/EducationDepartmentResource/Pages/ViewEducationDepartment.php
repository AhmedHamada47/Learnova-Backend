<?php

namespace App\Filament\Resources\Education\EducationDepartmentResource\Pages;

use App\Filament\Resources\Education\EducationDepartmentResource;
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