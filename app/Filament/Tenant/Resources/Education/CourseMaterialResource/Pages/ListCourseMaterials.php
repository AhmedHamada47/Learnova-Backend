<?php

namespace App\Filament\Tenant\Resources\Education\CourseMaterialResource\Pages;

use App\Filament\Tenant\Resources\Education\CourseMaterialResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCourseMaterials extends ListRecords
{
    protected static string $resource = CourseMaterialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('filament/education.create')),
        ];
    }
    
    public function getTitle(): string
    {
        return __('filament/education.list_course_materials');
    }
}