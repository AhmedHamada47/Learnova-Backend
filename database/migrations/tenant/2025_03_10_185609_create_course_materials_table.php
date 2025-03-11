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
            $table->id();
            $table->string('name');
            $table->string('type'); // youtube, pdf, text
            $table->text('description')->nullable();
            $table->longText('text')->nullable();
            $table->integer('duration_in_seconds')->nullable();
            $table->integer('number_of_pages')->nullable();
            $table->string('external_url')->nullable();
            $table->foreignId('material_id')->nullable()->constrained('course_materials')->onDelete('set null');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->timestamps();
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
