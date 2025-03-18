<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('teacher_courses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignUuid('course_id')->constrained('courses')->onDelete('cascade');
            $table->foreignUuid('semester_id')->constrained('education_semesters')->onDelete('cascade');
            $table->timestamps();

            // A teacher can only be assigned to a course once per semester
            $table->unique(['user_id', 'course_id', 'semester_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('teacher_courses');
    }
};
