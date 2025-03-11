<?php

namespace App\Models\Examination;

class offlineExam
{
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
}
