<?php

namespace App\Filament\Tenant\Resources\Education\CourseResource\Pages;

use App\Filament\Tenant\Resources\Education\CourseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCourse extends CreateRecord
{
    protected static string $resource = CourseResource::class;
}