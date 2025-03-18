<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class EducationDepartment extends Model
{
    use HasFactory;

    // UUID configuration
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'educational_category_id',
        'code',
        'color',
        'moderator_id',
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
     * Get the category that owns the department.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EducationCategory::class, 'educational_category_id');
    }

    /**
     * Get the user who moderates this department.
     */
    public function moderator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Tenant\Users\User::class, 'moderator_id');
    }

    /**
     * Get the courses that belong to this department.
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'educational_department_id');
    }

    /**
     * Get the online exams associated with this department.
     */
    public function onlineExams(): HasMany
    {
        return $this->hasMany(OnlineExam::class, 'educational_department_id');
    }

    /**
     * Get the offline exams associated with this department.
     */
    public function offlineExams(): HasMany
    {
        return $this->hasMany(OfflineExam::class, 'educational_department_id');
    }
}