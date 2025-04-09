<?php

namespace Database\Seeders\Tenant;

use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Users\User;
use App\Enums\UserType;
use Illuminate\Database\Seeder;

class EducationDepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all education categories
        $categoryIds = \App\Models\Tenant\Education\EducationCategory::pluck('id')->toArray();
        
        // Get moderator users to assign as department moderators
        $moderators = User::where('type', UserType::MODERATOR->value)->pluck('id')->toArray();
        
        $departments = [
            // Basic Education Departments
            [
                'name' => 'قسم الرياضيات',
                'code' => 'MATH',
                'color' => '#4285F4',
                'category_index' => 0, // Will map to التعليم الأساسي
            ],
            [
                'name' => 'قسم العلوم',
                'code' => 'SCI',
                'color' => '#34A853',
                'category_index' => 0,
            ],
            [
                'name' => 'قسم اللغة العربية',
                'code' => 'ARAB',
                'color' => '#FBBC05',
                'category_index' => 0,
            ],
            [
                'name' => 'قسم اللغة الإنجليزية',
                'code' => 'ENG',
                'color' => '#EA4335',
                'category_index' => 0,
            ],
            
            // Secondary Education Departments
            [
                'name' => 'قسم الفيزياء',
                'code' => 'PHYS',
                'color' => '#4285F4',
                'category_index' => 1, // Will map to التعليم الثانوي
            ],
            [
                'name' => 'قسم الكيمياء',
                'code' => 'CHEM',
                'color' => '#34A853',
                'category_index' => 1,
            ],
            [
                'name' => 'قسم الأحياء',
                'code' => 'BIO',
                'color' => '#FBBC05',
                'category_index' => 1,
            ],
            [
                'name' => 'قسم التاريخ',
                'code' => 'HIST',
                'color' => '#EA4335',
                'category_index' => 1,
            ],
            
            // University Education Departments
            [
                'name' => 'قسم هندسة الحاسبات',
                'code' => 'COMP',
                'color' => '#4285F4',
                'category_index' => 2, // Will map to التعليم الجامعي
            ],
            [
                'name' => 'قسم الهندسة المدنية',
                'code' => 'CIVIL',
                'color' => '#34A853',
                'category_index' => 2,
            ],
            [
                'name' => 'قسم الهندسة الكهربائية',
                'code' => 'ELEC',
                'color' => '#FBBC05',
                'category_index' => 2,
            ],
            [
                'name' => 'قسم الهندسة الميكانيكية',
                'code' => 'MECH',
                'color' => '#EA4335',
                'category_index' => 2,
            ],
            [
                'name' => 'قسم الطب البشري',
                'code' => 'MED',
                'color' => '#8E44AD',
                'category_index' => 2,
            ],
            [
                'name' => 'قسم طب الأسنان',
                'code' => 'DENT',
                'color' => '#2C3E50',
                'category_index' => 2,
            ],
            
            // Graduate Studies Departments
            [
                'name' => 'قسم الدراسات العليا للعلوم',
                'code' => 'GSCI',
                'color' => '#4285F4',
                'category_index' => 3, // Will map to الدراسات العليا
            ],
            [
                'name' => 'قسم الدراسات العليا للهندسة',
                'code' => 'GENG',
                'color' => '#34A853',
                'category_index' => 3,
            ],
            [
                'name' => 'قسم الدراسات العليا للطب',
                'code' => 'GMED',
                'color' => '#FBBC05',
                'category_index' => 3,
            ],
            
            // Technical Education Departments
            [
                'name' => 'قسم الميكانيكا',
                'code' => 'TMECH',
                'color' => '#4285F4',
                'category_index' => 4, // Will map to التعليم الفني
            ],
            [
                'name' => 'قسم الكهرباء',
                'code' => 'TELEC',
                'color' => '#34A853',
                'category_index' => 4,
            ],
            [
                'name' => 'قسم الإلكترونيات',
                'code' => 'TELECTRON',
                'color' => '#FBBC05',
                'category_index' => 4,
            ],
            
            // Religious Education Departments
            [
                'name' => 'قسم القرآن الكريم',
                'code' => 'QURAN',
                'color' => '#4285F4',
                'category_index' => 5, // Will map to التعليم الديني
            ],
            [
                'name' => 'قسم الفقه الإسلامي',
                'code' => 'FIQH',
                'color' => '#34A853',
                'category_index' => 5,
            ],
            [
                'name' => 'قسم الحديث النبوي',
                'code' => 'HADITH',
                'color' => '#FBBC05',
                'category_index' => 5,
            ],
        ];
        
        foreach ($departments as $department) {
            if (isset($categoryIds[$department['category_index']])) {
                // Get a random moderator for this department
                $moderatorId = $moderators[array_rand($moderators)];
                
                EducationDepartment::create([
                    'name' => $department['name'],
                    'code' => $department['code'],
                    'color' => $department['color'],
                    'educational_category_id' => $categoryIds[$department['category_index']],
                    'moderator_id' => $moderatorId,
                ]);
            }
        }
    }
}
