<?php

namespace Database\Seeders\tenant\Examination;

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
            $this->command->error('Please run OfflineExamSeeder first');
            return;
        }
        
        // Arabic model codes
        $arabicModelCodes = [
            'أ', 'ب', 'ج', 'د', 'هـ',
            'النموذج الأول', 'النموذج الثاني', 'النموذج الثالث',
            '1', '2', '3', '4'
        ];
        
        // Create 2-4 models for each offline exam
        foreach ($offlineExams as $exam) {
            $modelCount = rand(2, 4);
            
            // Shuffle the model codes
            shuffle($arabicModelCodes);
            
            // Create models with unique codes
            for ($i = 0; $i < $modelCount; $i++) {
                // Use Arabic letters or model names
                $modelCode = $arabicModelCodes[$i];
                
                // Create the model
                OfflineExamModel::create([
                    'model_code' => $modelCode,
                    'offline_exam_id' => $exam->id,
                ]);
            }
        }
    }
}
