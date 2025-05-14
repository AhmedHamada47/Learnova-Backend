<?php

namespace App\Filament\Tenant\Resources\Users\StudentResources\Pages;

use App\Filament\Tenant\Resources\Users\StudentResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewStudent extends ViewRecord
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->label(__('edit')),

            Actions\DeleteAction::make()
                ->label(__('delete')),
        ];
    }
}
