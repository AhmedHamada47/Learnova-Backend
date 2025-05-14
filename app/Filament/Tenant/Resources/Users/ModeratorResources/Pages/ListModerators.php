<?php

namespace App\Filament\Tenant\Resources\Users\ModeratorResources\Pages;
use App\Filament\Tenant\Resources\Users\ModeratorResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListModerators extends ListRecords
{
    protected static string $resource = ModeratorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('create')),
        ];
    }
}
