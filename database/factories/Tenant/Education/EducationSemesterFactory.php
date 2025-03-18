<?php

namespace database\factories\Tenant\Education;

use App\Models\Tenant\Education\EducationSemester;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Carbon\Carbon;

class EducationSemesterFactory extends Factory
{
    protected $model = EducationSemester::class;

    public function definition()
    {
        $startDate = $this->faker->dateTimeBetween('-2 years', '+1 month');
        $endDate = $this->faker->dateTimeBetween($startDate, Carbon::parse($startDate)->addMonths(6));
        
        return [
            'id' => Str::uuid(),
            'name' => $this->faker->randomElement(['Fall', 'Spring', 'Summer']) . ' ' . Carbon::parse($startDate)->format('Y'),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'active' => $this->faker->boolean(30), // 30% chance of being active
            'user_id' => User::factory(),
        ];
    }
    
    /**
     * Set semester as active
     */
    public function active()
    {
        return $this->state(function (array $attributes) {
            return [
                'active' => true,
            ];
        });
    }
    
    /**
     * Set semester as inactive
     */
    public function inactive()
    {
        return $this->state(function (array $attributes) {
            return [
                'active' => false,
            ];
        });
    }
    
    /**
     * Set the user who created this semester
     */
    public function createdBy(User $user)
    {
        return $this->state(function (array $attributes) use ($user) {
            return [
                'user_id' => $user->id,
            ];
        });
    }
}