<?php

namespace App\Models\Examination;

class OnlinePassedExams
{
    public $id;
    public $current_student_chance;
    public $student_total_chance;
    public $student_percentage;
    public $is_finished;
    public $is_answers_available;
    public $user_id;
    public $online_exam_id;
    public $semester_id;
    public $start_at;
    public $end_at;

}
