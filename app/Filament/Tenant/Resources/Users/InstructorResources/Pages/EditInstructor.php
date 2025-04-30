<?php

namespace App\Filament\Tenant\Resources\Users\InstructorResources\Pages;
use App\Filament\Tenant\Resources\Users\InstructorResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditInstructor extends EditRecord
{
    // Remove the Translatable trait
    // use EditRecord\Concerns\Translatable;

    protected static string $resource = InstructorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
            ->label(__('delete')),
//             Remove the LocaleSwitcher
             Actions\LocaleSwitcher::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
