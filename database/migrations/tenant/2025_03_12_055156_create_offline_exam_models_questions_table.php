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
        Schema::create('offline_exam_models_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('offline_exam_models_id')->constrained('offline_exam_models');
            $table->integer('max_mark');
            $table->foreignUuid('creator_id')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignUuid('question_id')->constrained('questions')->cascadeOnUpdate()->cascadeOnDelete();


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offline_exam_models_questions');
    }
};
