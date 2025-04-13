<?php

namespace App\Filament\Tenant\Resources\Education\EducationCategoryResource\Pages;


use App\Filament\Tenant\Resources\Education\EducationCategoryResource;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions;

class EditEducationCategory extends EditRecord
{
    protected static string $resource = EducationCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
