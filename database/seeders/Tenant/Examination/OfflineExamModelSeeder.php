<?php

namespace Database\Seeders\Tenant\Examination;

use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OfflineExamModel;
use Illuminate\Database\Seeder;

class OfflineExamModelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all offline exams
        $offlineExams = OfflineExam::all();

        if ($offlineExams->isEmpty()) {
            $this->command->info('No offline exams found. Please create offline exams first.');
            return;
        }

        $this->command->info('Creating offline exam models...');

        // Create models for each offline exam
        foreach ($offlineExams as $exam) {
            // Create between 2-4 models per exam (A, B, C, D)
            $modelCount = rand(2, 4);

            for ($i = 0; $i < $modelCount; $i++) {
                OfflineExamModel::factory()->create([
                    'offline_exam_id' => $exam->id,
                    'model_code' => chr(65 + $i), // A, B, C, D
                ]);
            }
        }

        $this->command->info('Created ' . OfflineExamModel::count() . ' offline exam models successfully.');
    }
}
