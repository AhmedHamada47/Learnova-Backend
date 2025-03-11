<?php

namespace App\Models\Tenant\Education;

use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherCourse extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',  // teacher ID
        'course_id',
        'semester_id',
    ];

    /**
     * Get the teacher (user) that owns the course assignment.
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the course that the teacher is assigned to.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the semester for this teacher-course assignment.
     */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(EducationSemester::class, 'semester_id');
    }

    /**
     * Scope a query to only include records from active semesters.
     */
    public function scopeInActiveSemester($query)
    {
        return $query->whereHas('semester', function ($query) {
            $query->where('active', true);
        });
    }
}