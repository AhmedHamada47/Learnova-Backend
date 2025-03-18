<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CourseIdea extends Model
{
    use HasFactory;

    // UUID configuration
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'order',
        'material_id',
        'user_id',
        'explained_at',
        'explained_by',
        'explained_in_semester_id',
        'course_id',
    ];

    protected $casts = [
        'explained_at' => 'datetime',
    ];

    /**
     * Boot function to handle UUID generation
     */
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (!$model->id) {
                $model->id = (string) Str::uuid();
            }
        });
    }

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
        return $this->belongsTo(EducationSemester::class, 'explained_in_semester_id');
    }

    /**
     * Get the random question groups that include this idea.
     */
    public function randomQuestionGroups(): HasMany
    {
        return $this->hasMany(RandomQuestionsGroup::class, 'course_idea_id');
    }

    /**
     * Get the questions for this course idea.
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'course_idea_id');
    }
}