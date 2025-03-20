<?php

namespace App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource\Pages;

use App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOfflineExam extends EditRecord
{
    protected static string $resource = OfflineExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->label(__('messages.delete')),
        ];
    }
}
