<?php

namespace App\Models\Examination;

class onlineExam
{
    public $id;
    public $name;
    public $description;
    public $allowed_chances;
    public $duration_in_seconds;
    public $min_percentage;
    public $published;
    public $show_student_answers_after_finish;
    public $show_correct_answers_after_finish;
    public $show_correct_answers_directly;
    public $show_explanation;
    public $question_number;
    public $random_questions;
    public $education_level_id;
    public $exam_category_id;
    public $course_id;
    public $user_id;
    public $start_at;
    public $end_at;

}
