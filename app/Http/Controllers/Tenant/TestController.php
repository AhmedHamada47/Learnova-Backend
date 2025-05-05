<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OfflineExamModel;
use App\Models\Tenant\Examination\StaticQuestion;
use App\Models\Tenant\Examination\RandomQuestionsGroup;
use App\Models\Tenant\Examination\ExamItem;
use App\Models\Tenant\Examination\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    /**
     * Test the functionality of creating an exam model with generated questions.
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function testExamModel(Request $request)
    {
        try {
            // Start a transaction
            DB::beginTransaction();
            
            // Get an existing exam, or create a new one if none exists
            $exam = OfflineExam::first();
            
            // If no exam exists, return error
            if (!$exam) {
                return response()->json([
                    'success' => false,
                    'message' => 'No offline exam found. Please create one first.'
                ]);
            }
            
            // Create a new exam model
            $model = OfflineExamModel::create([
                'model_code' => 'TEST-' . rand(100, 999),
                'offline_exam_id' => $exam->id,
            ]);
            
            // Create some test questions for the course
            $courseId = $exam->course_id;
            
            // Get or create a course idea for this course
            $courseIdea = \App\Models\Tenant\Education\CourseIdea::where('course_id', $courseId)->first();
            
            if (!$courseIdea) {
                return response()->json([
                    'success' => false,
                    'message' => 'No course idea found for the exam course. Please create one first.'
                ]);
            }
            
            // Create a new question
            $question = Question::create([
                'name' => 'Test Question ' . rand(100, 999),
                'hardness' => '2',
                'course_idea_id' => $courseIdea->id,
                'text' => 'This is a test question?',
                'type' => 'multiple_choice',
                'user_id' => auth()->id() ?? 1,
            ]);
            
            // Create a static question
            $staticQuestion = StaticQuestion::create([
                'question_id' => $question->id,
                'question_mark' => 5,
            ]);
            
            // Create a random question group
            $randomGroup = RandomQuestionsGroup::create([
                'question_count' => 1,
                'hardness_level' => '2',
                'question_mark' => 5,
                'course_idea_id' => $courseIdea->id,
            ]);
            
            // Link the static question to the exam
            ExamItem::create([
                'order' => 1,
                'examable_type' => OfflineExam::class,
                'examable_id' => $exam->id,
                'linkable_type' => StaticQuestion::class,
                'linkable_id' => $staticQuestion->id,
            ]);
            
            // Link the random question group to the exam
            ExamItem::create([
                'order' => 2,
                'examable_type' => OfflineExam::class,
                'examable_id' => $exam->id,
                'linkable_type' => RandomQuestionsGroup::class,
                'linkable_id' => $randomGroup->id,
            ]);
            
            // Auto-generate questions for the model
            $generatedQuestions = [];
            
            // Process each exam item
            $examItems = $exam->examItems()->with(['linkable'])->orderBy('order')->get();
            
            foreach ($examItems as $item) {
                if ($item->linkable_type === StaticQuestion::class) {
                    // Process static question
                    $staticQuestion = $item->linkable;
                    
                    if ($staticQuestion && $staticQuestion->question_id) {
                        $generatedQuestions[] = [
                            'question_id' => $staticQuestion->question_id,
                            'max_mark' => $staticQuestion->question_mark,
                        ];
                    }
                } elseif ($item->linkable_type === RandomQuestionsGroup::class) {
                    // Process random question group
                    $randomGroup = $item->linkable;
                    
                    if ($randomGroup) {
                        // Get course idea
                        $courseIdeaId = $randomGroup->course_idea_id;
                        $hardnessLevel = $randomGroup->hardness_level;
                        $questionCount = $randomGroup->question_count;
                        $questionMark = $randomGroup->question_mark;
                        
                        // Query for matching questions
                        $questions = Question::where('course_idea_id', $courseIdeaId)
                            ->where('hardness', $hardnessLevel)
                            ->inRandomOrder()
                            ->get();
                        
                        // Check if we have enough questions
                        if ($questions->count() < $questionCount) {
                            $courseIdeaName = "Unknown";
                            $courseIdea = $randomGroup->courseIdea;
                            if ($courseIdea) {
                                $courseIdeaName = $courseIdea->name;
                            }
                            
                            throw new \Exception("Not enough questions available. Found only {$questions->count()} questions, but {$questionCount} are needed for course idea \"{$courseIdeaName}\" with hardness level {$hardnessLevel}.");
                        }
                        
                        // Take only the number of questions we need
                        $selectedQuestions = $questions->take($questionCount);
                        
                        // Add questions to generated list
                        foreach ($selectedQuestions as $question) {
                            $generatedQuestions[] = [
                                'question_id' => $question->id,
                                'max_mark' => $questionMark,
                            ];
                        }
                    }
                }
            }
            
            // Create OfflineExamModelsQuestion records
            foreach ($generatedQuestions as $question) {
                \App\Models\Tenant\Examination\OfflineExamModelsQuestion::create([
                    'offline_exam_models_id' => $model->id,
                    'question_id' => $question['question_id'],
                    'max_mark' => $question['max_mark'],
                    'creator_id' => auth()->id() ?? 1,
                ]);
            }
            
            // Commit the transaction
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Exam model and questions generated successfully',
                'model' => $model,
                'questionsCount' => count($generatedQuestions)
            ]);
        } catch (\Exception $e) {
            // Rollback the transaction
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}
