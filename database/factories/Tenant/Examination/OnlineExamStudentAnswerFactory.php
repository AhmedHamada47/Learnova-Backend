<?php

namespace Database\Factories\Tenant\Examination;

use App\Models\Tenant\Examination\OnlineExamStudentAnswer;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Tenant\Examination\OnlineExamStudentAnswer>
 */
class OnlineExamStudentAnswerFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = OnlineExamStudentAnswer::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Random time between 5 seconds and 3 minutes (180 seconds)
        $timeTaken = $this->faker->numberBetween(5, 180);
        
        // Random correctness with 60% chance of being correct
        $isCorrect = $this->faker->boolean(60);
        
        // Random mark between 0 and 5
        $maxMark = $this->faker->randomElement([1, 2, 3, 5, 10]);
        $studentMark = $isCorrect ? $maxMark : $this->faker->randomElement([0, $maxMark * 0.25, $maxMark * 0.5]);
        
        return [
            'is_correct' => $isCorrect,
            'time_taken_to_answer' => $timeTaken,
            'student_awarded_mark' => $studentMark,
            'max_question_mark' => $maxMark,
            'answer' => json_encode(['selected_choice_id' => null]), // Will be updated in seeder
        ];
    }
    
    /**
     * Configure the model factory.
     *
     * @return $this
     */
    public function configure()
    {
        return $this->afterMaking(function (OnlineExamStudentAnswer $answer) {
            // Additional configurations if needed
        });
    }
}
