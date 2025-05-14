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
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('total_marks');
            $table->foreignId('education_level_id')->constrained('education_levels')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('exam_category_id')->constrained('exam_categories')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnUpdate()->nullOnDelete()->onDelete('cascade');;
            $table->foreignId('creator_id')->constrained('users')->cascadeOnUpdate()->onDelete('cascade');
            $table->foreignId('instructor_id')->constrained('users')->cascadeOnUpdate()->onDelete('cascade');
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
