<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('online_exam_student_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('question_id')->constrained('questions')->onDelete('cascade');
            $table->foreignId('online_passed_exam_id')->constrained('online_passed_exams')->onDelete('cascade');
            $table->json('answer')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('time_taken_to_answer')->nullable();
            $table->float('student_awarded_mark')->nullable();
            $table->unsignedInteger('max_question_mark')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('online_exam_student_answers');
    }
};
