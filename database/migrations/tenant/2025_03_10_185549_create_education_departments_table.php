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
        Schema::create('education_departments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code');
            $table->string('color');
            $table->uuid('educational_category_id');
            $table->uuid('moderator_id');
            $table->timestamps();
            
            $table->foreign('educational_category_id')
                  ->references('id')
                  ->on('education_categories')
                  ->onDelete('cascade');
                  
            $table->foreign('moderator_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('education_departments');
    }
};