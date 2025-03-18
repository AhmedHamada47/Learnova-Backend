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
        Schema::create('online_exams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('allowed_chances');
            $table->integer('duration_in_seconds');
            $table->integer('min_percentage');
            $table->boolean('is_published');
            $table->boolean('show_student_answers_after_finish');
            $table->boolean('show_correct_answers_after_finish');
            $table->boolean('show_correct_answers_directly');
            $table->boolean('show_explanation');
            $table->integer('question_number');
            $table->boolean('random_questions');
            $table->foreignUuid('education_level_id')->constrained('education_levels')->cascadeOnUpdate();
            $table->foreignUuid('exam_category_id')->constrained('exam_categories')->cascadeOnUpdate();
            $table->foreignUuid('course_id')->constrained('courses')->cascadeOnUpdate();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnUpdate();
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
        Schema::dropIfExists('online_exams');
    }
};
