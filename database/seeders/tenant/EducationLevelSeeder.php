<?php

namespace Database\Seeders\Tenant;

use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Database\Seeder;

class EducationLevelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all education categories
        $categoryIds = \App\Models\Tenant\Education\EducationCategory::pluck('id')->toArray();
        
        $levels = [
            // Basic Education Levels
            [
                'name' => 'الصف الأول الابتدائي',
                'code' => 'G1',
                'color' => '#FF5733',
                'category_index' => 0, // Will map to التعليم الأساسي
            ],
            [
                'name' => 'الصف الثاني الابتدائي',
                'code' => 'G2',
                'color' => '#FF9633',
                'category_index' => 0,
            ],
            [
                'name' => 'الصف الثالث الابتدائي',
                'code' => 'G3',
                'color' => '#FFC333',
                'category_index' => 0,
            ],
            [
                'name' => 'الصف الرابع الابتدائي',
                'code' => 'G4',
                'color' => '#FFEC33',
                'category_index' => 0,
            ],
            [
                'name' => 'الصف الخامس الابتدائي',
                'code' => 'G5',
                'color' => '#DAFF33',
                'category_index' => 0,
            ],
            [
                'name' => 'الصف السادس الابتدائي',
                'code' => 'G6',
                'color' => '#A1FF33',
                'category_index' => 0,
            ],
            
            // Middle School Levels
            [
                'name' => 'الصف الأول الإعدادي',
                'code' => 'M1',
                'color' => '#33FF57',
                'category_index' => 0,
            ],
            [
                'name' => 'الصف الثاني الإعدادي',
                'code' => 'M2',
                'color' => '#33FFB7',
                'category_index' => 0,
            ],
            [
                'name' => 'الصف الثالث الإعدادي',
                'code' => 'M3',
                'color' => '#33ECFF',
                'category_index' => 0,
            ],
            
            // Secondary Education Levels
            [
                'name' => 'الصف الأول الثانوي',
                'code' => 'S1',
                'color' => '#338CFF',
                'category_index' => 1, // Will map to التعليم الثانوي
            ],
            [
                'name' => 'الصف الثاني الثانوي',
                'code' => 'S2',
                'color' => '#3357FF',
                'category_index' => 1,
            ],
            [
                'name' => 'الصف الثالث الثانوي',
                'code' => 'S3',
                'color' => '#5733FF',
                'category_index' => 1,
            ],
            
            // University Education Levels
            [
                'name' => 'المستوى الأول',
                'code' => 'U1',
                'color' => '#8C33FF',
                'category_index' => 2, // Will map to التعليم الجامعي
            ],
            [
                'name' => 'المستوى الثاني',
                'code' => 'U2',
                'color' => '#C133FF',
                'category_index' => 2,
            ],
            [
                'name' => 'المستوى الثالث',
                'code' => 'U3',
                'color' => '#FF33EC',
                'category_index' => 2,
            ],
            [
                'name' => 'المستوى الرابع',
                'code' => 'U4',
                'color' => '#FF33B7',
                'category_index' => 2,
            ],
            
            // Graduate Studies Levels
            [
                'name' => 'الدبلوم',
                'code' => 'DIP',
                'color' => '#FF3381',
                'category_index' => 3, // Will map to الدراسات العليا
            ],
            [
                'name' => 'الماجستير',
                'code' => 'MSC',
                'color' => '#FF334D',
                'category_index' => 3,
            ],
            [
                'name' => 'الدكتوراه',
                'code' => 'PHD',
                'color' => '#FF3333',
                'category_index' => 3,
            ],
            
            // Technical Education Levels
            [
                'name' => 'السنة الأولى فني',
                'code' => 'T1',
                'color' => '#4D94FF',
                'category_index' => 4, // Will map to التعليم الفني
            ],
            [
                'name' => 'السنة الثانية فني',
                'code' => 'T2',
                'color' => '#4DB8FF',
                'category_index' => 4,
            ],
            [
                'name' => 'السنة الثالثة فني',
                'code' => 'T3',
                'color' => '#4DDCFF',
                'category_index' => 4,
            ],
            
            // Religious Education Levels
            [
                'name' => 'المستوى التمهيدي',
                'code' => 'R1',
                'color' => '#4DFFB8',
                'category_index' => 5, // Will map to التعليم الديني
            ],
            [
                'name' => 'المستوى المتوسط',
                'code' => 'R2',
                'color' => '#4DFF94',
                'category_index' => 5,
            ],
            [
                'name' => 'المستوى المتقدم',
                'code' => 'R3',
                'color' => '#4DFF70',
                'category_index' => 5,
            ],
        ];
        
        foreach ($levels as $level) {
            if (isset($categoryIds[$level['category_index']])) {
                EducationLevel::create([
                    'name' => $level['name'],
                    'code' => $level['code'],
                    'color' => $level['color'],
                    'educational_category_id' => $categoryIds[$level['category_index']],
                ]);
            }
        }
    }
}
