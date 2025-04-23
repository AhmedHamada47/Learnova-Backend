<?php

namespace App\Filament\Tenant\Resources\Academic\BranchResources\pages;

use App\Filament\Tenant\Resources\Academic\BranchResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateBranch extends CreateRecord
{
    protected static string $resource = BranchResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
