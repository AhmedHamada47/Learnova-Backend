<?php

namespace App\Filament\Tenant\Resources\Education\EducationSemesterResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationSemesterResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewEducationSemester extends ViewRecord
{
    protected static string $resource = EducationSemesterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}