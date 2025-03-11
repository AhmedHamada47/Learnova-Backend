<?php

namespace database\factories\Tenant;

use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class EducationSemesterFactory extends Factory
{
    protected $model = EducationSemester::class;

    public function definition()
    {
        $startDate = $this->faker->dateTimeBetween('-2 years', '+1 month');
        $endDate = $this->faker->dateTimeBetween($startDate, (clone $startDate)->modify('+6 months'));
        
        return [
            'name' => $this->faker->randomElement(['Fall', 'Spring', 'Summer']) . ' ' . $startDate->format('Y'),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'active' => $this->faker->boolean(30), // 30% chance of being active
            'user_id' => User::factory(),
        ];
    }
    
    public function active()
    {
        return $this->state(function (array $attributes) {
            return [
                'active' => true,
            ];
        });
    }
    
    public function inactive()
    {
        return $this->state(function (array $attributes) {
            return [
                'active' => false,
            ];
        });
    }
}