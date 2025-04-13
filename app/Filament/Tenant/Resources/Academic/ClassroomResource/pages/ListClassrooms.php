<?php

namespace App\Filament\Tenant\Resources\Academic\ClassroomResource\pages;

use App\Filament\Tenant\Resources\Academic\ClassroomResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListClassrooms extends ListRecords
{
    protected static string $resource = ClassroomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label(__('messages.create')),
        ];
    }
}
