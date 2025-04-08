<?php

namespace App\Filament\Tenant\Resources\Education\EducationCategoryResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationCategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEducationCategories extends ListRecords
{
    protected static string $resource = EducationCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}