<?php

namespace App\Filament\Tenant\Resources\Users\InstructorResources\Pages;
use App\Filament\Tenant\Resources\Users\InstructorResource;
use App\Enums\UserType;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateInstructor extends CreateRecord
{
    use CreateRecord\Concerns\Translatable;

    protected static string $resource = InstructorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\LocaleSwitcher::make(),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['type'] = UserType::INSTRUCTOR->value;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
