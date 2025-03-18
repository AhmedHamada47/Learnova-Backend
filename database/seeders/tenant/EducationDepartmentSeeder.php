<?php

namespace database\seeders\tenant;

use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;

class EducationDepartmentSeeder extends Seeder
{
    public function run()
    {
        $categories = EducationCategory::all();
        $users = User::whereIn('user_type', ['admin', 'teacher'])->get();

        if ($users->isEmpty()) {
            $users = User::factory(5)->create();
        }

        $departmentsByCategory = [
            'Science' => ['Physics', 'Chemistry', 'Biology', 'Mathematics'],
            'Engineering' => ['Civil', 'Mechanical', 'Electrical', 'Computer', 'Chemical'],
            'Arts and Humanities' => ['Literature', 'History', 'Philosophy', 'Languages'],
            'Business' => ['Marketing', 'Finance', 'Management', 'Accounting'],
            'Medicine' => ['Anatomy', 'Pharmacology', 'Surgery', 'Public Health'],
            'Law' => ['Criminal', 'Corporate', 'International', 'Constitutional'],
        ];

        foreach ($categories as $category) {
            $departments = $departmentsByCategory[$category->name] ?? ['General'];
            
            foreach ($departments as $index => $department) {
                EducationDepartment::factory()
                    ->forCategory($category)
                    ->withModerator($users->random())
                    ->create([
                        'name' => $department,
                        'code' => substr($department, 0, 3),
                        'color' => '#' . dechex(rand(0x000000, 0xFFFFFF)),
                    ]);
            }
        }
    }
}