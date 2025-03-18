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
        Schema::create('random_questions_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->integer('question_count');
            $table->integer('hardness_level');
            $table->float('question_mark');
            $table->foreignUuid('course_idea_id')->constrained('course_ideas')->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('random_questions_groups');
    }
};
