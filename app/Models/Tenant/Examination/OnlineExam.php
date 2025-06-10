<?php

namespace App\Models\Tenant\Examination;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationLevel;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class OnlineExam extends Model
{

    protected $fillable = [
        'name',
        'description',
        'allowed_chances',
        'duration_in_seconds',
        'min_percentage',
        'is_published',
        'show_student_answers_after_finish',
        'show_correct_answers_after_finish',
        'show_correct_answers_directly',
        'show_explanation',
        'question_number',
        'random_questions',
        'education_level_id',
        'exam_category_id',
        'course_id',
        'user_id',
        'start_at',
        'end_at',
        'extra_data',
        'generated_by_ai',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'show_student_answers_after_finish' => 'boolean',
        'show_correct_answers_after_finish' => 'boolean',
        'show_correct_answers_directly' => 'boolean',
        'show_explanation' => 'boolean',
        'random_questions' => 'boolean',
        'generated_by_ai' => 'boolean',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'extra_data' => 'array',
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
        return $this->belongsTo(User::class, 'user_id');
    }

    public function passedExams(): HasMany
    {
        return $this->hasMany(OnlinePassedExam::class);
    }

    public function examItems(): MorphMany
    {
        return $this->morphMany(ExamItem::class, 'examable');
    }
}
