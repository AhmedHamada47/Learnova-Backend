<?php

namespace App\Models\Tenant\Examination;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Question extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'id',
        'name',
        'hardness',//1-3
        'course_idea_id',
        'explanation_text',
        'user_id',
        'text',
        'type',
        'extra_info',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'extra_info' => 'array',
    ];
    public function getImageAttribute(): string|null
    {
        // Check if the media relationship is already loaded
        if ($this->relationLoaded('media') && $this->media->isNotEmpty()) {
            $avatarMedia = $this->media->where('collection_name', 'images')->first();
            return $avatarMedia ? $avatarMedia->getUrl() : null;
        }

        // Fallback to the existing method if the media relationship is not loaded
        if ($this->hasMedia('images')) {
            return $this->getFirstMediaUrl('images');
        }

        return null;
    }

    /**
     * Get the user who created the question.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the choices for the question.
     */
    public function choices(): HasMany
    {
        return $this->hasMany(Choice::class);
    }
    public function courseIdea(): BelongsTo
    {
        return $this->belongsTo(CourseIdea::class);
    }

    public function onlineExamStudentAnswers(): HasMany
    {
        return $this->hasMany(OnlineExamStudentAnswer::class);
    }

    public function offlineExamStudentAnswers(): HasMany
    {
        return $this->hasMany(OfflineExamStudentAnswer::class);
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


}
