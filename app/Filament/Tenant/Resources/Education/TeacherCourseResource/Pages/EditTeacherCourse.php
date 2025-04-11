<?php

namespace App\Filament\Resources\Education\TeacherCourseResource\Pages;

use App\Filament\Resources\Education\TeacherCourseResource;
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