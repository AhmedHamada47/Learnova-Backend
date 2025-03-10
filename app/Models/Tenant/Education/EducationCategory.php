<?php

namespace App\Models\Tenant\Education;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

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
}