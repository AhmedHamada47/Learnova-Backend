<?php

namespace App\Filament\Tenant\Resources\Education\TeacherCourseResource\Pages;

use App\Filament\Tenant\Resources\Education\TeacherCourseResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewTeacherCourse extends ViewRecord
{
    protected static string $resource = TeacherCourseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}