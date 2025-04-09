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
    public function getDocumentAttribute(): string|null
    {
        // Check if the media relationship is already loaded
        if ($this->relationLoaded('media') && $this->media->isNotEmpty()) {
            $docMedia = $this->media->where('collection_name', 'documents')->first();
            return $docMedia ? $docMedia->getUrl() : null;
        }

        // Fallback to the existing method if the media relationship is not loaded
        if ($this->hasMedia('documents')) {
            return $this->getFirstMediaUrl('documents');
        }

        return null;
    }
    public function getAudioAttribute(): string|null
    {
        // Check if the media relationship is already loaded
        if ($this->relationLoaded('media') && $this->media->isNotEmpty()) {
            $audioMedia = $this->media->where('collection_name', 'Audios')->first();
            return $audioMedia ? $audioMedia->getUrl() : null;
        }

        // Fallback to the existing method if the media relationship is not loaded
        if ($this->hasMedia('Audios')) {
            return $this->getFirstMediaUrl('Audios');
        }

        return null;
    }
    public function getImageAttribute(): string|null
    {
        // Check if the media relationship is already loaded
        if ($this->relationLoaded('media') && $this->media->isNotEmpty()) {
            $imageMedia = $this->media->where('collection_name', 'images')->first();
            return $imageMedia ? $imageMedia->getUrl() : null;
        }

        // Fallback to the existing method if the media relationship is not loaded
        if ($this->hasMedia('images')) {
            return $this->getFirstMediaUrl('images');
        }

        return null;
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
        $disk = app('tenant.filesystem.disk');

        $this->addMediaCollection('default')
            ->useDisk($disk);

        $this->addMediaCollection('documents')
            ->acceptsMimeTypes(['application/pdf'])
            ->singleFile()
            ->useDisk($disk);

        $this->addMediaCollection('images')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/jpg', 'image/webp'])
            ->singleFile()
            ->useDisk($disk);

        $this->addMediaCollection('Audios')
            ->acceptsMimeTypes(['audio/x-wav', 'audio/mpeg', 'audio/ogg', 'audio/wav', 'audio/mpeg3', 'audio/mp3'])
            ->singleFile()
            ->useDisk($disk);
    }
}
