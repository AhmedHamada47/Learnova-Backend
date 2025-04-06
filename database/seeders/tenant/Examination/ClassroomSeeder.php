<?php

namespace Database\Seeders\tenant\Examination;

use App\Models\Tenant\Academic\Branch;
use App\Models\Tenant\Academic\Classroom;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ClassroomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ensure there is at least one branch before seeding classrooms
        $branch = Branch::first();
        if (!$branch) {
            $branch = Branch::create([
                'id' => (string) Str::uuid(),
                'name' => 'Default Branch',
            ]);
        }

        // Insert multiple classrooms
        Classroom::insert([
            [
                'id' => (string) Str::uuid(),
                'name' => 'Classroom A',
                'branch_id' => $branch->id,
            ],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Classroom B',
                'branch_id' => $branch->id,
            ],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Classroom C',
                'branch_id' => $branch->id,
            ],
        ]);
    }
}
