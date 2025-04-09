<?php

namespace Database\Seeders\tenant\Examination;

use App\Models\Tenant\Examination\ExamItem;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use App\Models\Tenant\Examination\StaticQuestion;
use Illuminate\Database\Seeder;

class ExamItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all exams, questions, and question groups
        $onlineExams = OnlineExam::all();
        $offlineExams = OfflineExam::all();
        $staticQuestions = StaticQuestion::all();
        $randomQuestionGroups = RandomQuestionsGroup::all();
        
        if ($onlineExams->isEmpty() && $offlineExams->isEmpty()) {
            $this->command->error('Please run OnlineExamSeeder and OfflineExamSeeder first');
            return;
        }
        
        if ($staticQuestions->isEmpty() && $randomQuestionGroups->isEmpty()) {
            $this->command->error('Please run StaticQuestionSeeder and RandomQuestionsGroupSeeder first');
            return;
        }
        
        // Create exam items for online exams
        foreach ($onlineExams as $exam) {
            // Determine how many items to add (10-20)
            $itemCount = min(rand(10, 20), $staticQuestions->count() + $randomQuestionGroups->count());
            
            // Determine how many static questions vs random groups
            $staticQuestionRatio = 0.7; // 70% static questions, 30% random groups
            $staticQuestionCount = min(round($itemCount * $staticQuestionRatio), $staticQuestions->count());
            $randomGroupCount = min($itemCount - $staticQuestionCount, $randomQuestionGroups->count());
            
            // Select random static questions and random groups
            $selectedStaticQuestions = $staticQuestions->random($staticQuestionCount);
            $selectedRandomGroups = $randomQuestionGroups->random($randomGroupCount);
            
            // Create exam items for static questions
            $order = 1;
            foreach ($selectedStaticQuestions as $staticQuestion) {
                ExamItem::create([
                    'order' => $order++,
                    'examable_type' => get_class($exam),
                    'examable_id' => $exam->id,
                    'linkable_type' => get_class($staticQuestion),
                    'linkable_id' => $staticQuestion->id,
                ]);
            }
            
            // Create exam items for random question groups
            foreach ($selectedRandomGroups as $randomGroup) {
                ExamItem::create([
                    'order' => $order++,
                    'examable_type' => get_class($exam),
                    'examable_id' => $exam->id,
                    'linkable_type' => get_class($randomGroup),
                    'linkable_id' => $randomGroup->id,
                ]);
            }
        }
        
        // Create exam items for offline exams
        foreach ($offlineExams as $exam) {
            // Determine how many items to add (10-15)
            $itemCount = min(rand(10, 15), $staticQuestions->count());
            
            // For offline exams, use primarily static questions
            $selectedStaticQuestions = $staticQuestions->random($itemCount);
            
            // Create exam items for static questions
            $order = 1;
            foreach ($selectedStaticQuestions as $staticQuestion) {
                ExamItem::create([
                    'order' => $order++,
                    'examable_type' => get_class($exam),
                    'examable_id' => $exam->id,
                    'linkable_type' => get_class($staticQuestion),
                    'linkable_id' => $staticQuestion->id,
                ]);
            }
        }
    }
}
