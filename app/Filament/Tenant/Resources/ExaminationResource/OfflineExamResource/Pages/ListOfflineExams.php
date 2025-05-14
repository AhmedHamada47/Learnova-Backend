<?php

namespace App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource\Pages;

use App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOfflineExams extends ListRecords
{
    protected static string $resource = OfflineExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label(__('messages.create')),
        ];
    }

    public function getTitle(): string
    {
        return __('messages.offline-exams');
    }
}
