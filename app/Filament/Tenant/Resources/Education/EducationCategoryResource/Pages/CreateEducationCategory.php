<?php

namespace App\Filament\Tenant\Resources\Education\EducationCategoryResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEducationCategory extends CreateRecord
{
    protected static string $resource = EducationCategoryResource::class;
    
    public function getTitle(): string
    {
        return __('filament/education.create_education_category');
    }
}
