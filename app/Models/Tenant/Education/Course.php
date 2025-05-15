<?php
namespace App\Models\Tenant\Education;


use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
    
    public function department(): BelongsTo
    {
        return $this->belongsTo(EducationDepartment::class, 'educational_department_id');
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class, 'educational_level_id');
    }
    public function getImageAttribute(): string
    {
        // Check if the media relationship is already loaded
        if ($this->relationLoaded('media') && $this->media->isNotEmpty()) {
            $avatarMedia = $this->media->where('collection_name', 'images')->first();
            return $avatarMedia ? $avatarMedia->getUrl() : global_asset('images/material-holder.webp');
        }

        // Fallback to the existing method if the media relationship is not loaded
        if ($this->hasMedia('images')) {
            return $this->getFirstMediaUrl('images');
        }

        // Return default Image from public folder
        return global_asset('images/material-holder.webp');
    }
    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class);
    }

    public function ideas(): HasMany
    {
        return $this->hasMany(CourseIdea::class);
    }

    public function onlineExams(): HasMany
    {
        return $this->hasMany(OnlineExam::class);
    }

    public function offlineExams(): HasMany
    {
        return $this->hasMany(OfflineExam::class);
    }

    /**
     * Get the instructors for this course via the teacher_courses pivot table
     */
    public function instructors()
    {
        return $this->belongsToMany(User::class, 'teacher_courses', 'course_id', 'user_id')
            ->withPivot('semester_id')
            ->withTimestamps();
    }

    /**
     * Get the teacher_courses records for this course
     */
    public function teacherCourses(): HasMany
    {
        return $this->hasMany(TeacherCourse::class);
    }
    
    public function registerMediaCollections(): void
    {
        $disk = app('tenant.filesystem.disk');

        $this->addMediaCollection('default')
            ->useDisk($disk);

        $this->addMediaCollection('images')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->singleFile()
            ->useDisk($disk);
    }

    // public function department(): BelongsTo
    // {
    //     return $this->belongsTo(EducationDepartment::class, 'educational_department_id');
    // }

    // public function educationLevel(): BelongsTo
    // {
    //     return $this->belongsTo(EducationLevel::class, 'educational_level_id');
    // }

}
