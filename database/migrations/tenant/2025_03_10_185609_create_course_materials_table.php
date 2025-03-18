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
        Schema::create('course_materials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('type'); // youtube, pdf, text
            $table->text('description')->nullable();
            $table->longText('text')->nullable();
            $table->integer('duration_in_seconds')->nullable();
            $table->integer('number_of_pages')->nullable();
            $table->string('external_url')->nullable();
            $table->uuid('material_id')->nullable();
            $table->uuid('user_id');
            $table->uuid('course_id');
            $table->timestamps();
            
            $table->foreign('material_id')
                  ->references('id')
                  ->on('course_materials')
                  ->onDelete('set null');
                  
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('cascade');
                  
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
        Schema::dropIfExists('course_materials');
    }
};