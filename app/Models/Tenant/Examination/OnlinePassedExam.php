<?php

namespace App\Models\Tenant\Examination;

use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OnlinePassedExam extends Model
{

    protected $fillable = [
        'current_student_chance',
        'student_total_chance',
        'student_percentage',
        'is_finished',
        'is_answers_available',
        'user_id',
        'online_exam_id',
        'semester_id',
        'start_at',
        'end_at',
    ];

    protected $casts = [
        'is_finished' => 'boolean',
        'is_answers_available' => 'boolean',
        'student_percentage' => 'float',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function onlineExam(): BelongsTo
    {
        return $this->belongsTo(OnlineExam::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(EducationSemester::class, 'semester_id');
    }
    
    public function onlineExamStudentAnswers(): HasMany
    {
        return $this->hasMany(OnlineExamStudentAnswer::class, 'online_passed_exam_id');
    }
}
