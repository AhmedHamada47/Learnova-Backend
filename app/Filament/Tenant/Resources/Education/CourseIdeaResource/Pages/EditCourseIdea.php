<?php

namespace App\Filament\Tenant\Resources\Education\CourseIdeaResource\Pages;

use App\Filament\Tenant\Resources\Education\CourseIdeaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCourseIdea extends EditRecord
{
    protected static string $resource = CourseIdeaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}