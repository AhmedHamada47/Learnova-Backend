<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Illuminate\Support\Str;

class CourseMaterial extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    // UUID configuration
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'type',
        'description',
        'text',
        'duration_in_seconds',
        'number_of_pages',
        'external_url',
        'material_id',
        'user_id',
        'course_id',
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
     * Get the course that owns the material.
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the user that owns the material.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Tenant\Users\User::class);
    }

    /**
     * Get the parent material if this is a child material
     */
    public function parentMaterial(): BelongsTo
    {
        return $this->belongsTo(CourseMaterial::class, 'material_id');
    }

    /**
     * Get child materials linked to this material
     */
    public function childMaterials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class, 'material_id');
    }

    /**
     * Get course ideas that use this material
     */
    public function ideas(): HasMany
    {
        return $this->hasMany(CourseIdea::class, 'material_id');
    }

    /**
     * Register media collections for the model.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('pdf');
    }
}