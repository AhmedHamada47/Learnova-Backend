<?php

namespace App\Filament\Tenant\Resources\Education\EducationSemesterResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationSemesterResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEducationSemesters extends ListRecords
{
    protected static string $resource = EducationSemesterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('filament/education.create')),
        ];
    }
    
    public function getTitle(): string
    {
        return __('filament/education.list_education_semesters');
    }
}