<?php

namespace database\seeders\tenant;

use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EducationSemesterSeeder extends Seeder
{
    public function run()
    {
        $users = User::where('user_type', 'admin')->get();
        
        if ($users->isEmpty()) {
            $users = User::factory(1)->create();
        }
        
        $currentYear = Carbon::now()->year;
        $lastYear = $currentYear - 1;
        
        // Create last year's semesters (both inactive)
        EducationSemester::factory()
            ->inactive()
            ->createdBy($users->random())
            ->create([
                'name' => "Spring $lastYear",
                'start_date' => Carbon::create($lastYear, 1, 15),
                'end_date' => Carbon::create($lastYear, 6, 15),
            ]);
        
        EducationSemester::factory()
            ->inactive()
            ->createdBy($users->random())
            ->create([
                'name' => "Fall $lastYear",
                'start_date' => Carbon::create($lastYear, 8, 15),
                'end_date' => Carbon::create($lastYear, 12, 31),
            ]);
        
        // Create current year's semesters
        // Spring semester - active if current date is within its range
        $springStart = Carbon::create($currentYear, 1, 15);
        $springEnd = Carbon::create($currentYear, 6, 15);
        $isSpringActive = Carbon::now()->between($springStart, $springEnd);
        
        EducationSemester::factory()
            ->state(['active' => $isSpringActive])
            ->createdBy($users->random())
            ->create([
                'name' => "Spring $currentYear",
                'start_date' => $springStart,
                'end_date' => $springEnd,
            ]);
        
        // Fall semester - active if current date is within its range
        $fallStart = Carbon::create($currentYear, 8, 15);
        $fallEnd = Carbon::create($currentYear, 12, 31);
        $isFallActive = Carbon::now()->between($fallStart, $fallEnd);
        
        EducationSemester::factory()
            ->state(['active' => $isFallActive])
            ->createdBy($users->random())
            ->create([
                'name' => "Fall $currentYear",
                'start_date' => $fallStart,
                'end_date' => $fallEnd,
            ]);
    }
}