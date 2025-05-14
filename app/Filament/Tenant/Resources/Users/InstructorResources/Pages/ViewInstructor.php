<?php

namespace App\Filament\Tenant\Resources\Users\InstructorResources\Pages;

use App\Filament\Tenant\Resources\Users\InstructorResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewInstructor extends ViewRecord
{
    // Remove the Translatable trait
    // use ViewRecord\Concerns\Translatable;

    protected static string $resource = InstructorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            // Remove the LocaleSwitcher
            // Actions\LocaleSwitcher::make(),
        ];
    }
}
