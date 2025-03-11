<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseIdea extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'order',
        'material_id',
        'user_id',
        'explained_at',
        'explained_by',
        'explained_in_semester_id',
        'course_id',
    ];

    /**
     * Get the course that owns the idea.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the user that owns the idea.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Tenant\Users\User::class);
    }

    /**
     * Get the material that is associated with this idea.
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(CourseMaterial::class, 'material_id');
    }

    /**
     * Get the user who explained this idea.
     */
    public function explainedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Tenant\Users\User::class, 'explained_by');
    }

    /**
     * Get the semester in which this idea was explained.
     */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Tenant\Education\Semester::class, 'explained_in_semester_id');
    }
}