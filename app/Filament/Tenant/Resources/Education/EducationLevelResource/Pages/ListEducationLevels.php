<?php

namespace App\Filament\Tenant\Resources\Education\EducationLevelResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationLevelResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEducationLevels extends ListRecords
{
    protected static string $resource = EducationLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('filament/education.create')),
        ];
    }
    
    public function getTitle(): string
    {
        return __('filament/education.list_education_levels');
    }
}