<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Support\Str;

class Course extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    // Use UUID as primary key
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'code',
        'color',
        'educational_level_id',
        'educational_department_id',
    ];

    protected static function boot()
    {
        parent::boot();
        
        // Auto-generate UUID when creating a new record
        static::creating(function ($model) {
            if (!$model->id) {
                $model->id = (string) Str::uuid();
            }
        });
    }
    /**
     * Get the materials for the course.
     */
    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class);
    }

    /**
     * Get the ideas for the course.
     */
    public function ideas(): HasMany
    {
        return $this->hasMany(CourseIdea::class);
    }

    /**
     * Register media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('icons');
    }
    /**
     * Get the online exams for the course.
     */
    public function onlineExams(): HasMany
    {
        return $this->hasMany(OnlineExam::class, 'courses_id');
    }

    /**
     * Get the offline exams for the course.
     */
    public function offlineExams(): HasMany
    {
        return $this->hasMany(OfflineExam::class, 'course_id');
    }
}