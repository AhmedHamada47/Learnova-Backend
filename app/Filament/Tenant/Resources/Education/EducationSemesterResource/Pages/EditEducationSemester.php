<?php

namespace App\Filament\Tenant\Resources\Education\EducationSemesterResource\Pages;

use App\Filament\Tenant\Resources\Education\EducationSemesterResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEducationSemester extends EditRecord
{
    protected static string $resource = EducationSemesterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}