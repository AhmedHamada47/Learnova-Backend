<?php

namespace App\Services\Tenant\Examination;

use App\Models\Tenant\Examination\ExamItem;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\StaticQuestion;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use App\Services\Tenant\Examination\QuestionFactoryService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Exception;

class QuestionGenerationService
{
    protected $questionFactoryService;

    public function __construct(QuestionFactoryService $questionFactoryService)
    {
        $this->questionFactoryService = $questionFactoryService;
    }
    /**
     * Generate a complete set of questions and marks from exam items.
     * Returns a 2D array of [question_id, question_mark] and question details.
     * Ensures no duplicate question IDs by prioritizing static questions over random ones.
     *
     * @param Collection $examItems Collection of ExamItem models
     * @return array ['questions' => [...], 'question_mark_pairs' => [[question_id, mark], ...], 'total_marks' => float]
     * @throws Exception
     */
    public function generateFromExamItems(Collection $examItems): array
    {
        $questionMarkPairs = [];
        $questionDetails = [];
        $totalMarks = 0;
        $usedQuestionIds = []; // Track used question IDs to prevent duplicates

        // Process static questions first (priority)
        $staticItems = $examItems->where('linkable_type', StaticQuestion::class);
        if ($staticItems->isNotEmpty()) {
            $staticResult = $this->generateStaticQuestions($staticItems);
            $questionMarkPairs = array_merge($questionMarkPairs, $staticResult['question_mark_pairs']);
            $questionDetails = array_merge($questionDetails, $staticResult['questions']);
            $totalMarks += $staticResult['total_marks'];
            
            // Collect used question IDs from static questions
            $usedQuestionIds = array_merge($usedQuestionIds, $staticResult['used_question_ids']);
        }

        // Process random question groups, excluding already used question IDs
        $randomItems = $examItems->where('linkable_type', RandomQuestionsGroup::class);
        if ($randomItems->isNotEmpty()) {
            $randomResult = $this->generateRandomQuestions($randomItems, $usedQuestionIds);
            $questionMarkPairs = array_merge($questionMarkPairs, $randomResult['question_mark_pairs']);
            $questionDetails = array_merge($questionDetails, $randomResult['questions']);
            $totalMarks += $randomResult['total_marks'];
            
            // Update used question IDs
            $usedQuestionIds = array_merge($usedQuestionIds, $randomResult['used_question_ids']);
        }

        // Validate no duplicates exist
        $allQuestionIds = array_column($questionMarkPairs, 0);
        $uniqueQuestionIds = array_unique($allQuestionIds);
        
        if (count($allQuestionIds) !== count($uniqueQuestionIds)) {
            $duplicates = array_diff_assoc($allQuestionIds, $uniqueQuestionIds);
            Log::error('Duplicate question IDs detected after generation', [
                'total_questions' => count($allQuestionIds),
                'unique_questions' => count($uniqueQuestionIds),
                'duplicate_ids' => $duplicates
            ]);
            throw new Exception('Duplicate question IDs detected in exam generation');
        }

        Log::info('Question generation completed successfully', [
            'total_questions' => count($allQuestionIds),
            'static_questions' => $staticItems->count(),
            'random_questions' => $randomItems->count(),
            'total_marks' => $totalMarks
        ]);

        return [
            'questions' => $questionDetails,
            'question_mark_pairs' => $questionMarkPairs,
            'total_marks' => $totalMarks,
        ];
    }

    /**
     * Generate questions from static question items.
     *
     * @param Collection $staticItems Collection of ExamItem models with StaticQuestion linkable
     * @return array ['questions' => [...], 'question_mark_pairs' => [[question_id, mark], ...], 'total_marks' => float, 'used_question_ids' => [...]]
     * @throws Exception
     */
    public function generateStaticQuestions(Collection $staticItems): array
    {
        $questionMarkPairs = [];
        $questionDetails = [];
        $totalMarks = 0;
        $usedQuestionIds = [];

        // Get static question IDs to eager load
        $staticQuestionIds = $staticItems->pluck('linkable_id')->toArray();
        
        // Eager load static questions with their related questions and choices
        $staticQuestions = StaticQuestion::with([
            'question.choices' => function($query) {
                $query->orderBy('order');
            },
            'question.courseIdea'
        ])->whereIn('id', $staticQuestionIds)->get()->keyBy('id');

        foreach ($staticItems as $examItem) {
            $staticQuestion = $staticQuestions->get($examItem->linkable_id);
            
            if (!$staticQuestion || !$staticQuestion->question) {
                Log::warning("Static question not found or has no related question", [
                    'exam_item_id' => $examItem->id,
                    'static_question_id' => $examItem->linkable_id
                ]);
                continue;
            }

            $question = $staticQuestion->question;
            $questionMark = $staticQuestion->question_mark;

            // Check for duplicate question IDs within static questions
            if (in_array($question->id, $usedQuestionIds)) {
                Log::warning("Duplicate static question ID detected", [
                    'question_id' => $question->id,
                    'exam_item_id' => $examItem->id
                ]);
                continue;
            }

            // Add to question-mark pairs array
            $questionMarkPairs[] = [$question->id, $questionMark];
            $usedQuestionIds[] = $question->id;
            
            // Build question data using the factory
            try {
                $questionData = $this->questionFactoryService->createQuestion($question);
                $questionData['allocated_mark'] = $questionMark; // Add the allocated mark for this exam
                $questionData['order'] = $examItem->order;
                $questionDetails[] = $questionData;
                
                $totalMarks += $questionMark;
            } catch (Exception $e) {
                Log::error("Failed to build question data for static question", [
                    'question_id' => $question->id,
                    'error' => $e->getMessage()
                ]);
                throw new Exception("Failed to process static question ID {$question->id}: " . $e->getMessage());
            }
        }

        Log::info('Static questions generated', [
            'count' => count($usedQuestionIds),
            'question_ids' => $usedQuestionIds,
            'total_marks' => $totalMarks
        ]);

        return [
            'questions' => $questionDetails,
            'question_mark_pairs' => $questionMarkPairs,
            'total_marks' => $totalMarks,
            'used_question_ids' => $usedQuestionIds,
        ];
    }

    /**
     * Generate questions from random question group items.
     *
     * @param Collection $randomItems Collection of ExamItem models with RandomQuestionsGroup linkable
     * @param array $excludedQuestionIds Array of question IDs to exclude from selection
     * @return array ['questions' => [...], 'question_mark_pairs' => [[question_id, mark], ...], 'total_marks' => float, 'used_question_ids' => [...]]
     * @throws Exception
     */
    public function generateRandomQuestions(Collection $randomItems, array $excludedQuestionIds = []): array
    {
        $questionMarkPairs = [];
        $questionDetails = [];
        $totalMarks = 0;
        $usedQuestionIds = [];

        // Get random group IDs to eager load
        $randomGroupIds = $randomItems->pluck('linkable_id')->toArray();
        
        // Eager load random question groups with their course ideas
        $randomGroups = RandomQuestionsGroup::with('courseIdea')
            ->whereIn('id', $randomGroupIds)
            ->get()
            ->keyBy('id');

        foreach ($randomItems as $examItem) {
            $randomGroup = $randomGroups->get($examItem->linkable_id);
            
            if (!$randomGroup) {
                Log::warning("Random question group not found", [
                    'exam_item_id' => $examItem->id,
                    'random_group_id' => $examItem->linkable_id
                ]);
                continue;
            }

            // Get available questions excluding already used ones
            $availableQuestions = $this->getAvailableQuestionsForGroup($randomGroup, array_merge($excludedQuestionIds, $usedQuestionIds));
            
            if ($availableQuestions->count() < $randomGroup->question_count) {
                $errorMessage = "Not enough unique questions available for random group. Need: {$randomGroup->question_count}, Available: {$availableQuestions->count()}, Excluded: " . count(array_merge($excludedQuestionIds, $usedQuestionIds));
                Log::error($errorMessage, [
                    'random_group_id' => $randomGroup->id,
                    'course_idea_id' => $randomGroup->course_idea_id,
                    'hardness_level' => $randomGroup->hardness_level,
                    'excluded_question_ids' => array_merge($excludedQuestionIds, $usedQuestionIds),
                    'available_count' => $availableQuestions->count()
                ]);
                throw new Exception($errorMessage);
            }

            // Randomly select the required number of questions
            $selectedQuestions = $availableQuestions->random($randomGroup->question_count);

            foreach ($selectedQuestions as $question) {
                $questionMark = $randomGroup->question_mark;

                // Double-check for duplicates (safety measure)
                if (in_array($question->id, array_merge($excludedQuestionIds, $usedQuestionIds))) {
                    Log::warning("Duplicate question ID detected in random selection", [
                        'question_id' => $question->id,
                        'random_group_id' => $randomGroup->id
                    ]);
                    continue;
                }

                // Add to question-mark pairs array
                $questionMarkPairs[] = [$question->id, $questionMark];
                $usedQuestionIds[] = $question->id;
                
                // Build question data using the factory
                try {
                    $questionData = $this->questionFactoryService->createQuestion($question);
                    $questionData['allocated_mark'] = $questionMark; // Add the allocated mark for this exam
                    $questionData['order'] = $examItem->order;
                    $questionData['from_random_group'] = true;
                    $questionData['random_group_id'] = $randomGroup->id;
                    $questionDetails[] = $questionData;
                    
                    $totalMarks += $questionMark;
                } catch (Exception $e) {
                    Log::error("Failed to build question data for random question", [
                        'question_id' => $question->id,
                        'random_group_id' => $randomGroup->id,
                        'error' => $e->getMessage()
                    ]);
                    throw new Exception("Failed to process random question ID {$question->id}: " . $e->getMessage());
                }
            }
        }

        Log::info('Random questions generated', [
            'count' => count($usedQuestionIds),
            'question_ids' => $usedQuestionIds,
            'excluded_count' => count($excludedQuestionIds),
            'total_marks' => $totalMarks
        ]);

        return [
            'questions' => $questionDetails,
            'question_mark_pairs' => $questionMarkPairs,
            'total_marks' => $totalMarks,
            'used_question_ids' => $usedQuestionIds,
        ];
    }

    /**
     * Get available questions for a random question group.
     * This mirrors the logic from ManageExamItems.php
     *
     * @param RandomQuestionsGroup $randomGroup
     * @param array $excludedQuestionIds Array of question IDs to exclude
     * @return Collection
     */
    private function getAvailableQuestionsForGroup(RandomQuestionsGroup $randomGroup, array $excludedQuestionIds = []): Collection
    {
        $query = Question::with([
            'choices' => function($query) {
                $query->orderBy('order');
            },
            'courseIdea'
        ])
        ->where('course_idea_id', $randomGroup->course_idea_id)
        ->where('hardness', $randomGroup->hardness_level);
        
        // Exclude already used question IDs
        if (!empty($excludedQuestionIds)) {
            $query->whereNotIn('id', $excludedQuestionIds);
        }
        
        return $query->get();
    }

    /**
     * Get questions for continue mode (existing student session).
     * Loads questions that were already assigned to the student.
     *
     * @param array $questionIds Array of question IDs
     * @return array
     * @throws Exception
     */
    public function getQuestionsForContinueMode(array $questionIds): array
    {
        if (empty($questionIds)) {
            return [
                'questions' => [],
                'question_mark_pairs' => [],
                'total_marks' => 0,
            ];
        }

        // Load questions with eager loading to avoid N+1 queries
        $questions = Question::with([
            'choices' => function($query) {
                $query->orderBy('order');
            },
            'courseIdea'
        ])->whereIn('id', $questionIds)->get();

        $questionDetails = [];
        $questionMarkPairs = [];
        $totalMarks = 0;

        foreach ($questions as $question) {
            try {
                // Build question data using the factory
                $questionData = $this->questionFactoryService->createQuestion($question);
                $questionDetails[] = $questionData;
                
                // For continue mode, we don't have allocated marks from exam items
                // These will be loaded from student answers in the service layer
                $questionMarkPairs[] = [$question->id, null];
                
            } catch (Exception $e) {
                Log::error("Failed to build question data for continue mode", [
                    'question_id' => $question->id,
                    'error' => $e->getMessage()
                ]);
                throw new Exception("Failed to process question ID {$question->id}: " . $e->getMessage());
            }
        }

        return [
            'questions' => $questionDetails,
            'question_mark_pairs' => $questionMarkPairs,
            'total_marks' => $totalMarks, // Will be calculated from student answers
        ];
    }

    /**
     * Get questions for revision mode with answer visibility controls.
     *
     * @param array $questionIds Array of question IDs
     * @param bool $showCorrectAnswers Whether to show correct answers
     * @param bool $showExplanation Whether to show explanations
     * @return array
     * @throws Exception
     */
    public function getQuestionsForRevisionMode(array $questionIds, bool $showCorrectAnswers = false, bool $showExplanation = false): array
    {
        if (empty($questionIds)) {
            return [
                'questions' => [],
                'question_mark_pairs' => [],
                'total_marks' => 0,
            ];
        }

        // Load questions with eager loading to avoid N+1 queries
        $questions = Question::with([
            'choices' => function($query) {
                $query->orderBy('order');
            },
            'courseIdea'
        ])->whereIn('id', $questionIds)->get();

        $questionDetails = [];
        $questionMarkPairs = [];

        foreach ($questions as $question) {
            try {
                // Build revision question data using the factory
                $questionData = $this->questionFactoryService->createRevisionQuestion(
                    $question, 
                    $showCorrectAnswers, 
                    $showExplanation
                );
                $questionDetails[] = $questionData;
                
                // For revision mode, marks come from student answers
                $questionMarkPairs[] = [$question->id, null];
                
            } catch (Exception $e) {
                Log::error("Failed to build question data for revision mode", [
                    'question_id' => $question->id,
                    'error' => $e->getMessage()
                ]);
                throw new Exception("Failed to process question ID {$question->id}: " . $e->getMessage());
            }
        }

        return [
            'questions' => $questionDetails,
            'question_mark_pairs' => $questionMarkPairs,
            'total_marks' => 0, // Will be calculated from student answers
        ];
    }
}
