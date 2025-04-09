<?php

namespace Database\Seeders\Tenant;

use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all education departments and levels
        $departments = EducationDepartment::all();
        $levels = EducationLevel::all();
        
        $courses = [
            // Mathematics courses
            [
                'name' => 'الرياضيات الأساسية',
                'code' => 'MATH101',
                'color' => '#4285F4',
                'department_code' => 'MATH',
                'level_codes' => ['G1', 'G2', 'G3', 'G4', 'G5', 'G6'],
            ],
            [
                'name' => 'الجبر الأساسي',
                'code' => 'MATH201',
                'color' => '#5E97F6',
                'department_code' => 'MATH',
                'level_codes' => ['M1', 'M2', 'M3'],
            ],
            [
                'name' => 'حساب المثلثات',
                'code' => 'MATH301',
                'color' => '#7BAAF7',
                'department_code' => 'MATH',
                'level_codes' => ['S1', 'S2'],
            ],
            [
                'name' => 'التفاضل والتكامل',
                'code' => 'MATH401',
                'color' => '#97BDF8',
                'department_code' => 'MATH',
                'level_codes' => ['S3'],
            ],
            
            // Science courses
            [
                'name' => 'العلوم العامة',
                'code' => 'SCI101',
                'color' => '#34A853',
                'department_code' => 'SCI',
                'level_codes' => ['G1', 'G2', 'G3', 'G4', 'G5', 'G6'],
            ],
            [
                'name' => 'العلوم البيئية',
                'code' => 'SCI201',
                'color' => '#57BB76',
                'department_code' => 'SCI',
                'level_codes' => ['M1', 'M2', 'M3'],
            ],
            
            // Arabic Language courses
            [
                'name' => 'القراءة والكتابة',
                'code' => 'ARAB101',
                'color' => '#FBBC05',
                'department_code' => 'ARAB',
                'level_codes' => ['G1', 'G2', 'G3'],
            ],
            [
                'name' => 'النحو والصرف',
                'code' => 'ARAB201',
                'color' => '#FBC846',
                'department_code' => 'ARAB',
                'level_codes' => ['G4', 'G5', 'G6', 'M1', 'M2', 'M3'],
            ],
            [
                'name' => 'الأدب العربي',
                'code' => 'ARAB301',
                'color' => '#FCD470',
                'department_code' => 'ARAB',
                'level_codes' => ['S1', 'S2', 'S3'],
            ],
            
            // Physics courses
            [
                'name' => 'الفيزياء الميكانيكية',
                'code' => 'PHYS101',
                'color' => '#4285F4',
                'department_code' => 'PHYS',
                'level_codes' => ['S1'],
            ],
            [
                'name' => 'الكهرباء والمغناطيسية',
                'code' => 'PHYS201',
                'color' => '#5E97F6',
                'department_code' => 'PHYS',
                'level_codes' => ['S2'],
            ],
            [
                'name' => 'الفيزياء الحديثة',
                'code' => 'PHYS301',
                'color' => '#7BAAF7',
                'department_code' => 'PHYS',
                'level_codes' => ['S3'],
            ],
            
            // Chemistry courses
            [
                'name' => 'الكيمياء العامة',
                'code' => 'CHEM101',
                'color' => '#34A853',
                'department_code' => 'CHEM',
                'level_codes' => ['S1'],
            ],
            [
                'name' => 'الكيمياء العضوية',
                'code' => 'CHEM201',
                'color' => '#57BB76',
                'department_code' => 'CHEM',
                'level_codes' => ['S2'],
            ],
            [
                'name' => 'الكيمياء التحليلية',
                'code' => 'CHEM301',
                'color' => '#79CD99',
                'department_code' => 'CHEM',
                'level_codes' => ['S3'],
            ],
            
            // Computer Engineering courses
            [
                'name' => 'مقدمة في البرمجة',
                'code' => 'COMP101',
                'color' => '#4285F4',
                'department_code' => 'COMP',
                'level_codes' => ['U1'],
            ],
            [
                'name' => 'هياكل البيانات والخوارزميات',
                'code' => 'COMP201',
                'color' => '#5E97F6',
                'department_code' => 'COMP',
                'level_codes' => ['U1'],
            ],
            [
                'name' => 'تنظيم وعمارة الحاسب',
                'code' => 'COMP301',
                'color' => '#7BAAF7',
                'department_code' => 'COMP',
                'level_codes' => ['U2'],
            ],
            [
                'name' => 'نظم التشغيل',
                'code' => 'COMP401',
                'color' => '#97BDF8',
                'department_code' => 'COMP',
                'level_codes' => ['U2'],
            ],
            [
                'name' => 'شبكات الحاسب',
                'code' => 'COMP501',
                'color' => '#B4D0F9',
                'department_code' => 'COMP',
                'level_codes' => ['U3'],
            ],
            [
                'name' => 'قواعد البيانات',
                'code' => 'COMP601',
                'color' => '#D1E3FB',
                'department_code' => 'COMP',
                'level_codes' => ['U3'],
            ],
            [
                'name' => 'هندسة البرمجيات',
                'code' => 'COMP701',
                'color' => '#E1EDFC',
                'department_code' => 'COMP',
                'level_codes' => ['U4'],
            ],
            [
                'name' => 'الذكاء الاصطناعي',
                'code' => 'COMP801',
                'color' => '#F5F9FE',
                'department_code' => 'COMP',
                'level_codes' => ['U4'],
            ],
            
            // Civil Engineering courses
            [
                'name' => 'مبادئ الهندسة المدنية',
                'code' => 'CIVIL101',
                'color' => '#34A853',
                'department_code' => 'CIVIL',
                'level_codes' => ['U1'],
            ],
            [
                'name' => 'ميكانيكا المواد',
                'code' => 'CIVIL201',
                'color' => '#57BB76',
                'department_code' => 'CIVIL',
                'level_codes' => ['U1', 'U2'],
            ],
            [
                'name' => 'تصميم الخرسانة المسلحة',
                'code' => 'CIVIL301',
                'color' => '#79CD99',
                'department_code' => 'CIVIL',
                'level_codes' => ['U2', 'U3'],
            ],
            [
                'name' => 'هندسة الطرق والمرور',
                'code' => 'CIVIL401',
                'color' => '#9BDEBC',
                'department_code' => 'CIVIL',
                'level_codes' => ['U3', 'U4'],
            ],
            
            // Medicine courses
            [
                'name' => 'أساسيات التشريح',
                'code' => 'MED101',
                'color' => '#EA4335',
                'department_code' => 'MED',
                'level_codes' => ['U1'],
            ],
            [
                'name' => 'علم وظائف الأعضاء',
                'code' => 'MED201',
                'color' => '#EB6E60',
                'department_code' => 'MED',
                'level_codes' => ['U1'],
            ],
            [
                'name' => 'علم الأمراض',
                'code' => 'MED301',
                'color' => '#EE988D',
                'department_code' => 'MED',
                'level_codes' => ['U2'],
            ],
            [
                'name' => 'الطب الباطني',
                'code' => 'MED401',
                'color' => '#F1C3BA',
                'department_code' => 'MED',
                'level_codes' => ['U3'],
            ],
            [
                'name' => 'الجراحة العامة',
                'code' => 'MED501',
                'color' => '#F5DED9',
                'department_code' => 'MED',
                'level_codes' => ['U4'],
            ],
            
            // Quran studies
            [
                'name' => 'تجويد القرآن الكريم',
                'code' => 'QURAN101',
                'color' => '#4285F4',
                'department_code' => 'QURAN',
                'level_codes' => ['R1'],
            ],
            [
                'name' => 'حفظ القرآن الكريم (الجزء الأول)',
                'code' => 'QURAN201',
                'color' => '#5E97F6',
                'department_code' => 'QURAN',
                'level_codes' => ['R1'],
            ],
            [
                'name' => 'تفسير القرآن الكريم',
                'code' => 'QURAN301',
                'color' => '#7BAAF7',
                'department_code' => 'QURAN',
                'level_codes' => ['R2', 'R3'],
            ],
        ];
        
        foreach ($courses as $courseData) {
            $departmentId = null;
            
            // Find department by code
            foreach ($departments as $department) {
                if ($department->code === $courseData['department_code']) {
                    $departmentId = $department->id;
                    break;
                }
            }
            
            if (!$departmentId) {
                continue; // Skip if department not found
            }
            
            // Create course for each applicable level
            foreach ($courseData['level_codes'] as $levelCode) {
                $levelId = null;
                
                // Find level by code
                foreach ($levels as $level) {
                    if ($level->code === $levelCode) {
                        $levelId = $level->id;
                        break;
                    }
                }
                
                if (!$levelId) {
                    continue; // Skip if level not found
                }
                
                // Create the course
                Course::create([
                    'name' => $courseData['name'],
                    'code' => $courseData['code'] . '_' . $levelCode,
                    'color' => $courseData['color'],
                    'educational_level_id' => $levelId,
                    'educational_department_id' => $departmentId,
                ]);
            }
        }
    }
}
