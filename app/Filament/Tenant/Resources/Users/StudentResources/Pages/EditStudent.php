<?php

namespace App\Filament\Tenant\Resources\Users\StudentResources\Pages;
use App\Filament\Tenant\Resources\Users\StudentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make()
                ->label(__('view')),

            Actions\DeleteAction::make()
                ->label(__('delete')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
