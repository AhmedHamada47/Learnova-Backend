<?php

namespace App\Filament\Tenant\Resources\Education\EducationDepartmentResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationDepartmentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEducationDepartment extends CreateRecord
{
    protected static string $resource = EducationDepartmentResource::class;
    
    public function getTitle(): string
    {
        return __('filament/education.create_education_department');
    }
}