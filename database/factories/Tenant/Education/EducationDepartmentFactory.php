<?php

namespace database\factories\Tenant\Education;

use App\Models\Tenant\Education\EducationCategory;
use App\Models\Tenant\Education\EducationDepartment;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EducationDepartmentFactory extends Factory
{
    protected $model = EducationDepartment::class;

    public function definition()
    {
        return [
            'id' => Str::uuid(),
            'name' => $this->faker->unique()->words(3, true),
            'educational_category_id' => EducationCategory::factory(),
            'code' => $this->faker->unique()->regexify('[A-Z]{3}'),
            'color' => $this->faker->hexColor(),
            'moderator_id' => User::factory(),
        ];
    }
    
    /**
     * Configure the department for a specific category
     */
    public function forCategory(EducationCategory $category)
    {
        return $this->state(function (array $attributes) use ($category) {
            return [
                'educational_category_id' => $category->id,
            ];
        });
    }
    
    /**
     * Configure the department with a specific moderator
     */
    public function withModerator(User $user)
    {
        return $this->state(function (array $attributes) use ($user) {
            return [
                'moderator_id' => $user->id,
            ];
        });
    }
}