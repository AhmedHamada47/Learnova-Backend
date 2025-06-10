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
        Schema::table('online_exams', function (Blueprint $table) {
            // JSON column to store AI service response data
            $table->json('extra_data')->nullable()->after('end_at');
            
            // Boolean flag to indicate AI-generated exam
            $table->boolean('generated_by_ai')->default(false)->after('extra_data');
            
            // Index for faster queries on AI-generated exams
            $table->index(['generated_by_ai', 'course_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('online_exams', function (Blueprint $table) {
            $table->dropIndex(['generated_by_ai', 'course_id']);
            $table->dropColumn(['extra_data', 'generated_by_ai']);
        });
    }
};
