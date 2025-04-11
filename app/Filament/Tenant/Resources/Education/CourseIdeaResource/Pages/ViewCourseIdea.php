<?php

namespace App\Filament\Resources\Education\CourseIdeaResource\Pages;

use App\Filament\Resources\Education\CourseIdeaResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewCourseIdea extends ViewRecord
{
    protected static string $resource = CourseIdeaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}