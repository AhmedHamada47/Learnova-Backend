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
        Schema::create('offline_exams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('total_marks');
            $table->foreignUuid('education_level_id')->constrained('education_levels')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignUuid('exam_category_id')->constrained('exam_categories')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignUuid('course_id')->constrained('courses')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignUuid('creator_id')->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignUuid('instructor_id')->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('examine_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offline_exams');
    }
};
