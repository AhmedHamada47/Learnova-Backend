<?php

namespace Database\Factories\Tenant\Academic;

use App\Models\Tenant\Academic\Classroom;
use App\Models\Tenant\Academic\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tenant\Academic\Classroom>
 */
class ClassroomFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = Classroom::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => Str::uuid(),
            'name' => $this->faker->unique()->words(2, true),
            'branch_id' => Branch::factory(),
        ];
    }

    /**
     * Specify a specific branch for the classroom.
     *
     * @param Branch $branch
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function forBranch(Branch $branch): Factory
    {
        return $this->state(fn () => [
            'branch_id' => $branch->id,
        ]);
    }
}
