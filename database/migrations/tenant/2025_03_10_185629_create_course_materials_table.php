<?php

use App\Enums\CourseMaterialType;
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
            $table->enum('type', [
                CourseMaterialType::YoutubeVideo->value,
                CourseMaterialType::Pdf->value,
                CourseMaterialType::Audio->value,
                CourseMaterialType::Text->value,
                CourseMaterialType::Image->value,
            ]);
            $table->text('description')->nullable();
            $table->longText('text')->nullable();
            $table->integer('duration_in_seconds')->nullable();
            $table->integer('number_of_pages')->nullable();
            $table->string('external_url')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('course_id');
            $table->foreignId('course_idea_id')->nullable()->constrained('course_ideas')->nullOnDelete();
            $table->timestamps();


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
