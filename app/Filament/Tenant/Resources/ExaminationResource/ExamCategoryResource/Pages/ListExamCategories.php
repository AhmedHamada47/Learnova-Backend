<?php

namespace App\Filament\Tenant\Resources\ExaminationResource\ExamCategoryResource\Pages;

use App\Filament\Tenant\Resources\ExaminationResource\ExamCategoryResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListExamCategories extends ListRecords
{
    protected static string $resource = ExamCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label(__('messages.create')),
        ];
    }
}
