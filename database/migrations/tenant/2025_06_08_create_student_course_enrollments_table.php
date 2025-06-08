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
        Schema::create('student_course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('semester_id');
            $table->enum('status', ['active', 'dropped', 'completed', 'suspended'])->default('active');
            $table->date('enrollment_date');
            $table->date('completion_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');
            $table->foreign('semester_id')->references('id')->on('education_semesters')->onDelete('cascade');

            // Indexes for better performance
            $table->index(['user_id', 'semester_id']);
            $table->index(['course_id', 'semester_id']);
            $table->index(['user_id', 'course_id']);
            
            // Unique constraint to prevent duplicate enrollments
            $table->unique(['user_id', 'course_id', 'semester_id'], 'unique_student_course_semester');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_course_enrollments');
    }
};
