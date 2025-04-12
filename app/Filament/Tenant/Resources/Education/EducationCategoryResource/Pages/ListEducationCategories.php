<?php

namespace App\Filament\Resources\Education\EducationCategoryResource\Pages;

use App\Filament\Resources\EducationCategoryResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;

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