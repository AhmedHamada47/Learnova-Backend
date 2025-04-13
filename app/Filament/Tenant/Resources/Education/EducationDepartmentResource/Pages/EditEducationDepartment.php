<?php

namespace App\Filament\Tenant\Resources\Education\EducationDepartmentResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationDepartmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEducationDepartment extends EditRecord
{
    protected static string $resource = EducationDepartmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}