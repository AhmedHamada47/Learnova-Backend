<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Course extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'name',
        'code',
        'color',
        'educational_level_id',
        'educational_department_id',
    ];

    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class);
    }

    public function ideas(): HasMany
    {
        return $this->hasMany(CourseIdea::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('icons');
    }

    public function onlineExams(): HasMany
    {
        return $this->hasMany(OnlineExam::class, 'courses_id');
    }

    public function offlineExams(): HasMany
    {
        return $this->hasMany(OfflineExam::class, 'course_id');
    }
}
