<?php

namespace App\Filament\Tenant\Resources\Education\EducationCategoryResource\Pages;


use App\Filament\Tenant\Resources\Education\EducationCategoryResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;

class ListEducationCategories extends ListRecords
{
    protected static string $resource = EducationCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('filament/education.create')),
        ];
    }
    
    public function getTitle(): string
    {
        return __('filament/education.list_education_categories');
    }
}
