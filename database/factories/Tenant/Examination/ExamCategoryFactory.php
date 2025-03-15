<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Examination\ExamCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

class ExamCategoryFactory extends Factory
{
    protected $model = ExamCategory::class;

    public function definition(): array
    {
        return [
            'uuid' => Uuid::uuid4()->toString(),
            'name' => $this->faker->unique()->words(2, true),
        ];
    }
}
