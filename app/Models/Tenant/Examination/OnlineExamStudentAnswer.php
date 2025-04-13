<?php

namespace App\Models\Tenant\Examination;

use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnlineExamStudentAnswer extends Model
{
    protected $fillable = [
        'answer',
        'is_correct',
        'time_taken_to_answer',
        'student_awarded_mark',
        'max_question_mark',
        'user_id',
        'question_id',
        'online_passed_exam_id'
    ];

    protected $casts = [
        'answer' => 'array',
        'is_correct' => 'boolean',
        'student_awarded_mark' => 'float',
        'max_question_mark' => 'integer',
        'time_taken_to_answer' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the question that the student answered.
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Get the online passed exam that this answer belongs to.
     */
    public function onlinePassedExam(): BelongsTo
    {
        return $this->belongsTo(OnlinePassedExam::class);
    }

    /**
     * Get the user (student) who submitted this answer.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
