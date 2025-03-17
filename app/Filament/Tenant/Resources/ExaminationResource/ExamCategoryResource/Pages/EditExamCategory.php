<?php

namespace App\Filament\Tenant\Resources\ExaminationResource\ExamCategoryResource\Pages;

use App\Filament\Tenant\Resources\ExaminationResource\ExamCategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditExamCategory extends EditRecord
{
    protected static string $resource = ExamCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->label(__('messages.delete')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
