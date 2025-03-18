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
        Schema::create('online_passed_exams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->integer('current_student_chance');
            $table->integer('student_total_chance');
            $table->float('student_percentage');
            $table->boolean('is_finished');
            $table->boolean('is_answers_available');
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignUuid('online_exam_id')->constrained('online_exams')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignUuid('semester_id')->constrained('education_semesters')->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('online_passed_exams');
    }
};
