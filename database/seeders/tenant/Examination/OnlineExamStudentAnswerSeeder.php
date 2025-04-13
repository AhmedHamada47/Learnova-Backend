<?php

namespace Database\Seeders\tenant\Examination;

use App\Enums\QuestionType;
use App\Models\Tenant\Examination\ExamItem;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\OnlineExamStudentAnswer;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\StaticQuestion;
use App\Models\Tenant\Users\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class OnlineExamStudentAnswerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all online passed exams that are finished
        $passedExams = OnlinePassedExam::where('is_finished', true)->get();
        
        if ($passedExams->isEmpty()) {
            $this->command->error('Please ensure OnlinePassedExamSeeder is run first and generated finished exams');
            return;
        }
        
        $this->command->info('Creating student answers for ' . $passedExams->count() . ' finished online exams');
        
        foreach ($passedExams as $passedExam) {
            $this->createAnswersForPassedExam($passedExam);
        }
        
        $this->command->info('Finished creating student answers');
    }
    
    /**
     * Create answers for a specific online passed exam
     */
    private function createAnswersForPassedExam(OnlinePassedExam $passedExam): void
    {
        // Get the online exam
        $exam = $passedExam->onlineExam;
        
        // Get the student (user)
        $student = $passedExam->user;
        
        // Calculate student's percentage to determine how many questions they got right
        $studentPercentage = $passedExam->student_percentage;
        
        // Get questions from the exam
        $questions = $this->getQuestionsFromExam($exam);
        
        if ($questions->isEmpty()) {
            return; // Skip exams with no questions
        }
        
        // Track total possible mark and awarded mark to ensure percentage is accurate
        $totalPossibleMark = 0;
        $totalAwardedMark = 0;
        
        // Create answers for each question
        foreach ($questions as $question) {
            // Check if an answer already exists to avoid duplicates
            $existingAnswer = OnlineExamStudentAnswer::where([
                'user_id' => $student->id,
                'question_id' => $question->id,
                'online_passed_exam_id' => $passedExam->id,
            ])->first();
            
            if ($existingAnswer) {
                continue; // Skip if answer already exists
            }
            
            // Assign a random mark value between 1 and 10 based on question hardness
            $maxMark = $this->getMarkForQuestion($question);
            $totalPossibleMark += $maxMark;
            
            // Determine if this answer should be correct based on student's overall percentage
            $shouldBeCorrect = $this->shouldAnswerBeCorrect($studentPercentage);
            
            // For correct answers, award full marks; for incorrect, give partial or zero
            $studentMark = $shouldBeCorrect ? $maxMark : $this->getPartialMark($maxMark);
            $totalAwardedMark += $studentMark;
            
            // Generate an answer based on question type
            $answerData = $this->generateAnswer($question, $shouldBeCorrect);
            
            // Calculate time taken based on question hardness and correctness
            $timeTaken = $this->calculateTimeTaken($question, $shouldBeCorrect);
            
            // Create the answer
            OnlineExamStudentAnswer::create([
                'user_id' => $student->id,
                'question_id' => $question->id,
                'online_passed_exam_id' => $passedExam->id,
                'answer' => $answerData,
                'is_correct' => $shouldBeCorrect,
                'time_taken_to_answer' => $timeTaken,
                'student_awarded_mark' => $studentMark,
                'max_question_mark' => $maxMark,
            ]);
        }
        
        // Adjust the last answer if necessary to match the expected percentage
        $this->adjustLastAnswerToMatchPercentage($passedExam, $totalPossibleMark, $totalAwardedMark);
    }
    
    /**
     * Get the mark value for a question based on its hardness
     */
    private function getMarkForQuestion(Question $question): int
    {
        switch ($question->hardness) {
            case '1':
                return rand(1, 3);
            case '2':
                return rand(3, 5);
            case '3':
                return rand(5, 10);
            default:
                return 2;
        }
    }
    
    /**
     * Determine if an answer should be correct based on student's overall percentage
     */
    private function shouldAnswerBeCorrect(float $studentPercentage): bool
    {
        // Higher student percentage means higher chance of correct answer
        return rand(1, 100) <= $studentPercentage;
    }
    
    /**
     * Get a partial mark for incorrect answers (0% to 75% of max mark)
     */
    private function getPartialMark(int $maxMark): float
    {
        $percentages = [0, 0, 0, 25, 25, 50, 50, 75];
        $percentage = $percentages[array_rand($percentages)];
        
        return $maxMark * ($percentage / 100);
    }
    
    /**
     * Generate an answer based on question type
     */
    private function generateAnswer(Question $question, bool $shouldBeCorrect): array
    {
        $answerData = [];
        
        switch ($question->type) {
            case QuestionType::MultipleChoice->value:
            case QuestionType::TrueFalse->value:
                // For multiple choice or true/false, select a choice
                $choices = $question->choices;
                
                if ($choices->isNotEmpty()) {
                    if ($shouldBeCorrect) {
                        // Get the correct choice
                        $correctChoice = $choices->where('is_correct', true)->first();
                        $answerData['selected_choice_id'] = $correctChoice ? $correctChoice->id : null;
                    } else {
                        // Get an incorrect choice
                        $incorrectChoices = $choices->where('is_correct', false);
                        $incorrectChoice = $incorrectChoices->isEmpty() ? null : $incorrectChoices->random();
                        $answerData['selected_choice_id'] = $incorrectChoice ? $incorrectChoice->id : null;
                    }
                }
                break;
                
            case QuestionType::KeywordsEssay->value:
                // For essay questions, generate a mock text answer
                $answers = [
                    'هذا هو الجواب الذي كتبه الطالب على السؤال المقالي.',
                    'جواب مختصر يحتوي على بعض الكلمات المفتاحية.',
                    'إجابة تفصيلية تشرح النقاط الرئيسية المطلوبة في السؤال المقالي.',
                    'يمكن تلخيص الإجابة في النقاط التالية: أولاً، ثانياً، ثالثاً.',
                    'الإجابة تعتمد على فهم الطالب للموضوع وقدرته على التعبير.',
                ];
                
                $answerData['text'] = $answers[array_rand($answers)];
                
                // Add some keywords if it should be correct
                if ($shouldBeCorrect && isset($question->extra_info['keywords'])) {
                    $keywords = $question->extra_info['keywords'];
                    $numKeywords = min(count($keywords), rand(1, count($keywords)));
                    $selectedKeywords = array_slice($keywords, 0, $numKeywords);
                    
                    $keywordText = ' تم استخدام الكلمات المفتاحية: ' . implode('، ', $selectedKeywords);
                    $answerData['text'] .= $keywordText;
                }
                break;
                
            default:
                $answerData['text'] = 'إجابة غير معروفة';
        }
        
        return $answerData;
    }
    
    /**
     * Calculate time taken based on question hardness and correctness
     */
    private function calculateTimeTaken(Question $question, bool $isCorrect): int
    {
        // Define time ranges based on hardness (in seconds)
        $timeRanges = [
            '1' => ['min' => 5, 'max' => 30],   // Easy questions: 5-30 seconds
            '2' => ['min' => 20, 'max' => 60],  // Medium questions: 20-60 seconds
            '3' => ['min' => 45, 'max' => 180], // Hard questions: 45-180 seconds
        ];
        
        $range = $timeRanges[$question->hardness] ?? $timeRanges['1'];
        
        // Incorrect answers might take longer
        if (!$isCorrect) {
            $range['min'] = (int)($range['min'] * 1.2);
            $range['max'] = (int)($range['max'] * 1.5);
        }
        
        return rand($range['min'], $range['max']);
    }
    
    /**
     * Get questions from the exam
     */
    private function getQuestionsFromExam(OnlineExam $exam): Collection
    {
        $questions = collect();
        
        // Get exam items related to this exam
        $examItems = ExamItem::where('examable_type', get_class($exam))
            ->where('examable_id', $exam->id)
            ->get();
            
        foreach ($examItems as $examItem) {
            // Handle static questions
            if ($examItem->linkable_type === StaticQuestion::class) {
                $staticQuestion = StaticQuestion::find($examItem->linkable_id);
                if ($staticQuestion && $staticQuestion->question) {
                    $questions->push($staticQuestion->question);
                }
            }
            
            // Note: Random question groups would need a different approach
            // For seeding purposes, we'll just get some random questions if needed
        }
        
        // If no questions found via exam items, get some random questions as fallback
        if ($questions->isEmpty() && $exam->question_number > 0) {
            $randomQuestions = Question::inRandomOrder()
                ->limit($exam->question_number)
                ->get();
                
            $questions = $randomQuestions;
        }
        
        return $questions;
    }
    
    /**
     * Adjust the last answer to match the expected percentage
     */
    private function adjustLastAnswerToMatchPercentage(
        OnlinePassedExam $passedExam, 
        float $totalPossibleMark, 
        float $totalAwardedMark
    ): void {
        // Skip if no possible marks
        if ($totalPossibleMark <= 0) {
            return;
        }
        
        // Calculate current percentage
        $currentPercentage = ($totalAwardedMark / $totalPossibleMark) * 100;
        
        // If current percentage is too far from expected, adjust the last answer
        $tolerance = 5; // 5% tolerance
        if (abs($currentPercentage - $passedExam->student_percentage) > $tolerance) {
            // Get the last answer
            $lastAnswer = OnlineExamStudentAnswer::where('online_passed_exam_id', $passedExam->id)
                ->latest('id')
                ->first();
                
            if ($lastAnswer) {
                // Calculate the needed mark adjustment
                $targetTotalMark = ($passedExam->student_percentage / 100) * $totalPossibleMark;
                $markDifference = $targetTotalMark - $totalAwardedMark;
                
                // Apply the adjustment (within the bounds of the question's max mark)
                $newMark = max(0, min($lastAnswer->max_question_mark, $lastAnswer->student_awarded_mark + $markDifference));
                
                // Update correctness based on the new mark
                $newIsCorrect = $newMark >= $lastAnswer->max_question_mark * 0.7;
                
                $lastAnswer->update([
                    'student_awarded_mark' => $newMark,
                    'is_correct' => $newIsCorrect,
                ]);
            }
        }
    }
}
