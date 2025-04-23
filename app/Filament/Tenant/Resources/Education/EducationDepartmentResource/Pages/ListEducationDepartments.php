<?php

namespace App\Filament\Tenant\Resources\Education\EducationDepartmentResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationDepartmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEducationDepartments extends ListRecords
{
    protected static string $resource = EducationDepartmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('filament/education.create')),
        ];
    }
    
    public function getTitle(): string
    {
        return __('filament/education.list_education_departments');
    }
}