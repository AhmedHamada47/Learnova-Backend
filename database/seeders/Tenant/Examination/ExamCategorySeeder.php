<?php

namespace Database\Seeders\Tenant\Examination;

use App\Models\Tenant\Examination\ExamCategory;
use Illuminate\Database\Seeder;
use Ramsey\Uuid\Uuid;

class ExamCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Midterm Exams',
            'Final Exams',
            'Quizzes',
            'Homework',
            'Practice Tests',
            'Certification Exams',
            'Placement Tests',
        ];

        foreach ($categories as $category) {
            ExamCategory::create([
                'uuid' => Uuid::uuid4()->toString(),
                'name' => $category,
            ]);
        }
        $this->command->info('Exam categories seeded successfully.');
    }
}
