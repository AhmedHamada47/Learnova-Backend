<?php

use App\Enums\QuestionType;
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
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('hardness', ['1', '2', '3']);
            $table->foreignId('course_idea_id')->constrained('course_ideas')->onDelete('cascade');
            $table->text('explanation_text')->nullable();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->text('text');
            $table->enum('type', [
                QuestionType::MultipleChoice->value,
                QuestionType::TrueFalse->value,
                QuestionType::KeywordsEssay->value,
            ]);
            $table->json('extra_info')->nullable();
            $table->timestamps();
            // Indexes for better performance
            $table->index('course_idea_id');
            $table->index('type');
            $table->index('hardness');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
