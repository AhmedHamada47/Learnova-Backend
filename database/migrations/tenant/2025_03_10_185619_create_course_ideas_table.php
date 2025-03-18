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
        Schema::create('course_ideas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->integer('order');
            $table->uuid('material_id');
            $table->uuid('user_id');
            $table->timestamp('explained_at')->nullable();
            $table->uuid('explained_by')->nullable();
            $table->uuid('explained_in_semester_id')->nullable();
            $table->uuid('course_id');
            $table->timestamps();
            
            $table->foreign('material_id')
                  ->references('id')
                  ->on('course_materials')
                  ->onDelete('cascade');
                  
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('cascade');
                  
            $table->foreign('explained_by')
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null');
                  
            $table->foreign('explained_in_semester_id')
                  ->references('id')
                  ->on('education_semesters')
                  ->onDelete('set null');
                  
            $table->foreign('course_id')
                  ->references('id')
                  ->on('courses')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('course_ideas');
    }
};
