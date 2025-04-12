<?php

namespace App\Filament\Resources\Education\EducationCategoryResource\Pages;

use App\Filament\Resources\Education\EducationCategoryResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Actions;

class ViewEducationCategory extends ViewRecord
{
    protected static string $resource = EducationCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}