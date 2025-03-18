<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EducationSemester extends Model
{
    use HasFactory;

    // UUID configuration
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'start_date',
        'end_date',
        'active',
        'user_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'active' => 'boolean',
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
     * Get the user who created this semester.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Tenant\Users\User::class);
    }

    /**
     * Get the course ideas that were explained in this semester.
     */
    public function courseIdeas(): HasMany
    {
        return $this->hasMany(CourseIdea::class, 'explained_in_semester_id');
    }
}