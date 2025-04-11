<?php

namespace App\Filament\Resources\Education\EducationSemesterResource\Pages;

use App\Filament\Resources\Education\EducationSemesterResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEducationSemesters extends ListRecords
{
    protected static string $resource = EducationSemesterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}