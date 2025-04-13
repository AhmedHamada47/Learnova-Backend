<?php

namespace Database\Seeders\tenant;

use Database\Seeders\tenant\Examination\ExamItemSeeder;
use Database\Seeders\tenant\Examination\OfflineExamModelSeeder;
use Database\Seeders\tenant\Examination\OfflineExamModelsQuestionSeeder;
use Database\Seeders\tenant\Examination\OfflineExamSeeder;
use Database\Seeders\tenant\Examination\OfflineExamStudentAnswerSeeder;
use Database\Seeders\tenant\Examination\OnlineExamSeeder;
use Database\Seeders\tenant\Examination\OnlineExamStudentAnswerSeeder;
use Database\Seeders\tenant\Examination\OnlinePassedExamSeeder;
use Database\Seeders\tenant\Examination\QuestionSeeder;
use Database\Seeders\tenant\Examination\RandomQuestionsGroupSeeder;
use Database\Seeders\tenant\Examination\StaticQuestionSeeder;
use Illuminate\Database\Seeder;

class ExaminationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Run seeders in correct dependency order
        $this->call([
            // 1. Create questions first
            QuestionSeeder::class,
            
            // 2. Create question groups and static questions
            RandomQuestionsGroupSeeder::class,
            StaticQuestionSeeder::class,
            
            // 3. Create exams
            OnlineExamSeeder::class,
            OfflineExamSeeder::class,
            
            // 4. Create offline exam models
            OfflineExamModelSeeder::class,
            OfflineExamModelsQuestionSeeder::class,
            
            // 5. Connect exams with questions
            ExamItemSeeder::class,
            
            // 6. Create student exam records
            OnlinePassedExamSeeder::class,
            OnlineExamStudentAnswerSeeder::class, // New seeder for student answers
            OfflineExamStudentAnswerSeeder::class,
        ]);
    }
}
