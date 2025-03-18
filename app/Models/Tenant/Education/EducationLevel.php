<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class EducationLevel extends Model
{
    use HasFactory;

    // UUID configuration
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'code',
        'color',
        'educational_category_id',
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
     * Get the category that owns the level.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EducationCategory::class, 'educational_category_id');
    }

    /**
     * Get the courses that belong to this level.
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'educational_level_id');
    }

    /**
     * Get the online exams for this educational level.
     */
    public function onlineExams(): HasMany
    {
        return $this->hasMany(OnlineExam::class, 'educational_level_id');
    }

    /**
     * Get the offline exams for this educational level.
     */
    public function offlineExams(): HasMany
    {
        return $this->hasMany(OfflineExam::class, 'educational_level_id');
    }
}