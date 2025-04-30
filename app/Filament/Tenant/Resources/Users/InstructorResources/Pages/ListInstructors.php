<?php

namespace App\Filament\Tenant\Resources\Users\InstructorResources\Pages;
use App\Filament\Tenant\Resources\Users\InstructorResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListInstructors extends ListRecords
{
    // Make sure this trait is not used
    // use ListRecords\Concerns\Translatable;

    protected static string $resource = InstructorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('create')),
        ];
    }
}
