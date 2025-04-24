<?php

namespace App\Filament\Tenant\Resources\OnlineExam\Pages;

use App\Filament\Tenant\Resources\OnlineExam\OnlineExamResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Actions;

class ListOnlineExams extends ListRecords
{
    protected static string $resource = OnlineExamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('online_exam.create_online_exam')),
        ];
    }

    public function getTitle(): string
    {
        return __('online_exam.online_exams');
    }
}
