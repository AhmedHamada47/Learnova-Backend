<?php

namespace Database\Seeders\tenant\Examination;

use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Users\User;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class QuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $faker = Faker::create();

        // Loop to create multiple records
        foreach (range(1, 10) as $index) { // Adjust the number of records to seed as needed
            Question::create([
                'id' => (string) Str::uuid(),
                'name' => $faker->word,
                'hardness' => $faker->randomElement([1, 2, 3]),
                'course_idea_id' => $faker->randomNumber(),
                'explanation_text' => $faker->paragraph,
                'user_id' => User::inRandomOrder()->first()->id, // Assuming there are users in your DB
                'text' => $faker->sentence,
                'type' => $faker->randomElement(['multiple_choice', 'true_false','keyword_answer']),
                'extra_info' => json_encode([
                    'hint' => $faker->sentence,
                    'source' => $faker->word,
                ]),
            ]);
        }
    }
}
