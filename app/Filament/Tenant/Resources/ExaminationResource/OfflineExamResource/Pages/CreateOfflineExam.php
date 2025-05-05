<?php

namespace App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource\Pages;

use App\Filament\Tenant\Resources\ExaminationResource\OfflineExamResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreateOfflineExam extends CreateRecord
{
    protected static string $resource = OfflineExamResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('messages.exam_created'))
            ->body(__('messages.add_questions_now'));
    }
}
