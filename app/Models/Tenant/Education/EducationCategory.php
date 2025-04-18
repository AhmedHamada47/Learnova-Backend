<?php

namespace App\Models\Tenant\Education;

use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OnlineExam;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class EducationCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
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
