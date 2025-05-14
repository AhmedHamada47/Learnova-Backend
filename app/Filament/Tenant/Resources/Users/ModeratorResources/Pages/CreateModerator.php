<?php
namespace App\Filament\Tenant\Resources\Users\ModeratorResources\Pages;
use App\Filament\Tenant\Resources\Users\ModeratorResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateModerator extends CreateRecord
{
    protected static string $resource = ModeratorResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
