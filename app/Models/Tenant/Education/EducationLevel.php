<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationLevel extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'color',
        'educational_category_id',
    ];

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
}