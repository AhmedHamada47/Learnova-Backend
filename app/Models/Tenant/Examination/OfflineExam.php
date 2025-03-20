<?php

namespace App\Models\Tenant\Examination;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class OfflineExam extends Model
{
    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'description',
        'total_marks',
        'education_level_id',
        'exam_category_id',
        'course_id',
        'creator_id',
        'instructor_id',
        'examine_at',
    ];

    protected $casts = [
        'examine_at' => 'datetime',
    ];

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function examCategory(): BelongsTo
    {
        return $this->belongsTo(ExamCategory::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function models(): HasMany
    {
        return $this->hasMany(OfflineExamModel::class);
    }

    public function examItems(): MorphMany
    {
        return $this->morphMany(ExamItem::class, 'examable');
    }
}
