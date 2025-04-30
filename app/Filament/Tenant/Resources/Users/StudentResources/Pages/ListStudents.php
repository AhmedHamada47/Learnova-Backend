<?php

namespace App\Filament\Tenant\Resources\Users\StudentResources\Pages;
use App\Filament\Tenant\Resources\Users\StudentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('create')),
        ];
    }
}
