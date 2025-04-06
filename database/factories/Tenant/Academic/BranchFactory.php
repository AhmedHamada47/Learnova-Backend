<?php

namespace Database\Factories\Tenant\Academic;

use App\Models\Tenant\Academic\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tenant\Academic\Branch>
 */
class BranchFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Branch::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => Str::uuid(),
            'name' => $this->faker->company() . ' Branch',
            'address' => $this->faker->address(),
            'phone' => $this->faker->phoneNumber(),
            'link' => $this->faker->url(),
        ];
    }
}
