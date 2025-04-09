<?php

namespace Database\Seeders\Tenant;

use App\Enums\UserType;
use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EducationSemesterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get a moderator user to be the creator of the semesters
        $moderator = User::where('type', UserType::MODERATOR->value)->first();
        
        if (!$moderator) {
            // If no moderator exists, get any user
            $moderator = User::first();
        }
        
        $semesters = [
            [
                'name' => 'الفصل الدراسي الأول 2024-2025',
                'start_date' => '2024-09-01',
                'end_date' => '2024-12-31',
                'active' => true,
            ],
            [
                'name' => 'الفصل الدراسي الثاني 2024-2025',
                'start_date' => '2025-01-15',
                'end_date' => '2025-05-15',
                'active' => false,
            ],
            [
                'name' => 'الفصل الصيفي 2025',
                'start_date' => '2025-06-01',
                'end_date' => '2025-07-31',
                'active' => false,
            ],
            [
                'name' => 'الفصل الدراسي الأول 2025-2026',
                'start_date' => '2025-09-01',
                'end_date' => '2025-12-31',
                'active' => false,
            ],
        ];
        
        foreach ($semesters as $semester) {
            EducationSemester::create([
                'name' => $semester['name'],
                'start_date' => Carbon::parse($semester['start_date']),
                'end_date' => Carbon::parse($semester['end_date']),
                'active' => $semester['active'],
                'user_id' => $moderator->id,
            ]);
        }
    }
}
