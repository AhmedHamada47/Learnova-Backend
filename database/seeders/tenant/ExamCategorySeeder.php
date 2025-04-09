<?php

namespace Database\Seeders\Tenant;

use App\Models\Tenant\Examination\ExamCategory;
use Illuminate\Database\Seeder;

class ExamCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'اختبار شهري',
            'امتحان نصف الفصل',
            'امتحان نهاية الفصل',
            'اختبار قصير',
            'تقييم مستمر',
            'اختبار تشخيصي',
            'اختبار تجريبي',
            'امتحان نهائي',
        ];
        
        foreach ($categories as $category) {
            ExamCategory::create([
                'name' => $category,
            ]);
        }
    }
}
