<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class EducationCategory extends Model
{
    use HasFactory;

    // UUID configuration
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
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
     * Get the departments that belong to this category.
     */
    public function departments(): HasMany
    {
        return $this->hasMany(EducationDepartment::class, 'educational_category_id');
    }

    /**
     * Get the levels that belong to this category.
     */
    public function levels(): HasMany
    {
        return $this->hasMany(EducationLevel::class, 'educational_category_id');
    }

    /**
     * Get the online exams that belong to this category.
     */
    public function onlineExams(): HasMany
    {
        return $this->hasMany(OnlineExam::class, 'educational_category_id');
    }

    /**
     * Get the offline exams that belong to this category.
     */
    public function offlineExams(): HasMany
    {
        return $this->hasMany(OfflineExam::class, 'educational_category_id');
    }
}