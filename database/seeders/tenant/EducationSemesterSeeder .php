<?php

namespace Database\Seeders\tenant;

use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EducationSemesterSeeder extends Seeder
{
    public function run()
    {
        $users = User::all();
        
        if ($users->isEmpty()) {
            $users = User::factory(1)->create();
        }
        
        $currentYear = Carbon::now()->year;
        $lastYear = $currentYear - 1;
        
        // Create last year's semesters
        EducationSemester::create([
            'name' => "Spring $lastYear",
            'start_date' => Carbon::create($lastYear, 1, 15),
            'end_date' => Carbon::create($lastYear, 6, 15),
            'active' => false,
            'user_id' => $users->random()->id,
        ]);
        
        EducationSemester::create([
            'name' => "Fall $lastYear",
            'start_date' => Carbon::create($lastYear, 8, 15),
            'end_date' => Carbon::create($lastYear, 12, 31),
            'active' => false,
            'user_id' => $users->random()->id,
        ]);
        
        // Create current year's semesters
        EducationSemester::create([
            'name' => "Spring $currentYear",
            'start_date' => Carbon::create($currentYear, 1, 15),
            'end_date' => Carbon::create($currentYear, 6, 15),
            'active' => Carbon::now()->between(
                Carbon::create($currentYear, 1, 15),
                Carbon::create($currentYear, 6, 15)
            ),
            'user_id' => $users->random()->id,
        ]);
        
        EducationSemester::create([
            'name' => "Fall $currentYear",
            'start_date' => Carbon::create($currentYear, 8, 15),
            'end_date' => Carbon::create($currentYear, 12, 31),
            'active' => Carbon::now()->between(
                Carbon::create($currentYear, 8, 15),
                Carbon::create($currentYear, 12, 31)
            ),
            'user_id' => $users->random()->id,
        ]);
    }
}