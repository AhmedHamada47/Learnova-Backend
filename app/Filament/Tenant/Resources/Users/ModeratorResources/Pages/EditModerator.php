<?php

namespace App\Filament\Tenant\Resources\Users\ModeratorResources\Pages;

use App\Filament\Tenant\Resources\Users\ModeratorResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditModerator extends EditRecord
{
    protected static string $resource = ModeratorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label(__('delete')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
