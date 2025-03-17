<?php

namespace App\Filament\Tenant\Resources\ExaminationResource\ExamCategoryResource\Pages;

use App\Filament\Tenant\Resources\ExaminationResource\ExamCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateExamCategory extends CreateRecord
{
    protected static string $resource = ExamCategoryResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
