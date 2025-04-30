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
        Schema::create('offline_exam_student_answers', function (Blueprint $table) {
            $table->id();
            $table->integer('student_awarded_mark');
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->onDelete('cascade');
            $table->foreignId('offline_exam_model_id')->constrained('offline_exam_models');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offline_exam_student_answers');
    }
};
