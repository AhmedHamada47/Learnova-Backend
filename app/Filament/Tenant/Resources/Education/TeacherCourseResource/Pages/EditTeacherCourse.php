<?php

namespace App\Filament\Tenant\Resources\Education\TeacherCourseResource\Pages;

use App\Filament\Tenant\Resources\Education\TeacherCourseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTeacherCourse extends EditRecord
{
    protected static string $resource = TeacherCourseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}