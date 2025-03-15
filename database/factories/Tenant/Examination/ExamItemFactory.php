<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Examination\ExamItem;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use App\Models\Tenant\Examination\StaticQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;
use Ramsey\Uuid\Uuid;

class ExamItemFactory extends Factory
{
    protected $model = ExamItem::class;

    public function definition(): array
    {
        $examable = OnlineExam::factory()->create();
        $linkable = $this->faker->boolean(50)
            ? StaticQuestion::factory()->create()
            : RandomQuestionsGroup::factory()->create();

        return [
            'uuid' => Uuid::uuid4()->toString(),
            'order' => $this->faker->numberBetween(1, 20),
            'examable_type' => get_class($examable),
            'examable_id' => $examable->uuid,
            'linkable_type' => get_class($linkable),
            'linkable_id' => $linkable->uuid,
        ];
    }

    public function forOnlineExam(OnlineExam $exam): self
    {
        return $this->state(function (array $attributes) use ($exam) {
            return [
                'examable_type' => get_class($exam),
                'examable_id' => $exam->uuid,
            ];
        });
    }

    public function withStaticQuestion(): self
    {
        return $this->state(function (array $attributes) {
            $question = StaticQuestion::factory()->create();

            return [
                'linkable_type' => get_class($question),
                'linkable_id' => $question->uuid,
            ];
        });
    }

    public function withRandomQuestionGroup(): self
    {
        return $this->state(function (array $attributes) {
            $group = RandomQuestionsGroup::factory()->create();

            return [
                'linkable_type' => get_class($group),
                'linkable_id' => $group->uuid,
            ];
        });
    }
}
