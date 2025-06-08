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
        // Add composite indexes for OnlineExamStudentAnswer table
        Schema::table('online_exam_student_answers', function (Blueprint $table) {
            // Index for common query pattern: get answers by passed exam
            $table->index(['online_passed_exam_id', 'question_id'], 'idx_online_exam_answers_passed_exam_question');
            
            // Index for user-specific queries
            $table->index(['user_id', 'question_id'], 'idx_online_exam_answers_user_question');
            
            // Index for question-specific lookups
            $table->index(['question_id', 'user_id'], 'idx_online_exam_answers_question_user');
            
            // Index for correctness analysis
            $table->index(['is_correct', 'user_id'], 'idx_online_exam_answers_correct_user');
        });

        // Add composite indexes for ExamItem table  
        Schema::table('exam_items', function (Blueprint $table) {
            // Index for polymorphic exam queries with ordering
            $table->index(['examable_type', 'examable_id', 'order'], 'idx_exam_items_examable_order');
            
            // Index for linkable polymorphic queries
            $table->index(['linkable_type', 'linkable_id'], 'idx_exam_items_linkable');
        });

        // Add indexes for Questions table
        Schema::table('questions', function (Blueprint $table) {
            // Index for course idea and hardness filtering (used in random selection)
            $table->index(['course_idea_id', 'hardness'], 'idx_questions_course_idea_hardness');
            
            // Index for question type filtering
            $table->index(['type', 'course_idea_id'], 'idx_questions_type_course_idea');
            
            // Index for user-created questions
            $table->index(['user_id', 'course_idea_id'], 'idx_questions_user_course_idea');
        });

        // Add indexes for OnlinePassedExam table
        Schema::table('online_passed_exams', function (Blueprint $table) {
            // Index for user exam sessions
            $table->index(['user_id', 'online_exam_id', 'semester_id'], 'idx_passed_exams_user_exam_semester');
            
            // Index for exam completion status
            $table->index(['online_exam_id', 'is_finished'], 'idx_passed_exams_exam_finished');
            
            // Index for percentage analysis
            $table->index(['student_percentage', 'is_finished'], 'idx_passed_exams_percentage_finished');
        });

        // Add indexes for StaticQuestion table
        Schema::table('static_questions', function (Blueprint $table) {
            // Index for question lookups
            $table->index(['question_id'], 'idx_static_questions_question');
        });

        // Add indexes for RandomQuestionsGroup table
        Schema::table('random_questions_groups', function (Blueprint $table) {
            // Index for course idea filtering
            $table->index(['course_idea_id', 'hardness_level'], 'idx_random_groups_course_hardness');
        });

        // Add indexes for Choices table
        Schema::table('choices', function (Blueprint $table) {
            // Index for question choices with ordering
            $table->index(['question_id', 'order'], 'idx_choices_question_order');
            
            // Index for correct answer lookups
            $table->index(['question_id', 'is_correct'], 'idx_choices_question_correct');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes for OnlineExamStudentAnswer table
        Schema::table('online_exam_student_answers', function (Blueprint $table) {
            $table->dropIndex('idx_online_exam_answers_passed_exam_question');
            $table->dropIndex('idx_online_exam_answers_user_question');
            $table->dropIndex('idx_online_exam_answers_question_user');
            $table->dropIndex('idx_online_exam_answers_correct_user');
        });

        // Drop indexes for ExamItem table
        Schema::table('exam_items', function (Blueprint $table) {
            $table->dropIndex('idx_exam_items_examable_order');
            $table->dropIndex('idx_exam_items_linkable');
        });

        // Drop indexes for Questions table
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex('idx_questions_course_idea_hardness');
            $table->dropIndex('idx_questions_type_course_idea');
            $table->dropIndex('idx_questions_user_course_idea');
        });

        // Drop indexes for OnlinePassedExam table
        Schema::table('online_passed_exams', function (Blueprint $table) {
            $table->dropIndex('idx_passed_exams_user_exam_semester');
            $table->dropIndex('idx_passed_exams_exam_finished');
            $table->dropIndex('idx_passed_exams_percentage_finished');
        });

        // Drop indexes for StaticQuestion table
        Schema::table('static_questions', function (Blueprint $table) {
            $table->dropIndex('idx_static_questions_question');
        });

        // Drop indexes for RandomQuestionsGroup table
        Schema::table('random_questions_groups', function (Blueprint $table) {
            $table->dropIndex('idx_random_groups_course_hardness');
        });

        // Drop indexes for Choices table
        Schema::table('choices', function (Blueprint $table) {
            $table->dropIndex('idx_choices_question_order');
            $table->dropIndex('idx_choices_question_correct');
        });
    }
};
