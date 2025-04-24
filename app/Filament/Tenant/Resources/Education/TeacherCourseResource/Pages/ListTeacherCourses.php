<?php

namespace App\Filament\Tenant\Resources\Education\TeacherCourseResource\Pages;

use App\Filament\Tenant\Resources\Education\TeacherCourseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTeacherCourses extends ListRecords
{
    protected static string $resource = TeacherCourseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label(__('filament/education.create')),
        ];
    }
    
    public function getTitle(): string
    {
        return __('filament/education.list_teacher_courses');
    }
}