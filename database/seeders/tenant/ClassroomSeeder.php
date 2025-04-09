<?php

namespace Database\Seeders\Tenant;

use App\Models\Tenant\Academic\Branch;
use App\Models\Tenant\Academic\Classroom;
use Illuminate\Database\Seeder;

class ClassroomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all branches
        $branches = Branch::all();
        
        if ($branches->isEmpty()) {
            $this->command->info('No branches found, skipping Classroom seeding.');
            return;
        }
        
        $classroomTypes = [
            'قاعة دراسية',
            'معمل حاسب آلي',
            'معمل علوم',
            'معمل فيزياء',
            'معمل كيمياء',
            'قاعة محاضرات',
            'مكتبة',
            'قاعة امتحانات',
        ];
        
        $classroomNumbers = [
            '101', '102', '103', '104', '105',
            '201', '202', '203', '204', '205',
            '301', '302', '303', '304', '305',
            '401', '402', '403', '404', '405',
        ];
        
        foreach ($branches as $branch) {
            // Create 5-10 classrooms per branch
            $numClassrooms = rand(5, 10);
            
            for ($i = 0; $i < $numClassrooms; $i++) {
                $type = $classroomTypes[array_rand($classroomTypes)];
                $number = $classroomNumbers[array_rand($classroomNumbers)];
                
                Classroom::create([
                    'name' => $type . ' ' . $number,
                    'branch_id' => $branch->id,
                ]);
            }
        }
    }
}
