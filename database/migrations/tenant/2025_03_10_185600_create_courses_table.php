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
        Schema::create('courses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('code');
            $table->string('color');
            
            // If your related models are also using UUIDs, change these to UUID fields
            // Otherwise, keep them as-is if they're still using incremental IDs
            $table->foreignId('educational_level_id')->constrained('education_levels')->onDelete('cascade');
            $table->foreignId('educational_department_id')->constrained('education_departments')->onDelete('cascade');
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};