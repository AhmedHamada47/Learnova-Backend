<?php

namespace App\Filament\Tenant\Resources\Education\CourseIdeaResource\Pages;

use App\Filament\Tenant\Resources\Education\CourseIdeaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCourseIdeas extends ListRecords
{
    protected static string $resource = CourseIdeaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}