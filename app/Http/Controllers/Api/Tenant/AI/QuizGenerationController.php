<?php

namespace App\Http\Controllers\Api\Tenant\AI;

use App\Http\Controllers\Controller;
use App\Services\AI\AIQuizService;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\ExamItem;
use App\Models\Tenant\Examination\StaticQuestion;
use App\Models\Tenant\Examination\Question;
use App\Models\Tenant\Examination\ExamCategory;
use App\Models\Tenant\Education\EducationLevel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Exception;

class QuizGenerationController extends Controller
{
    protected AIQuizService $aiQuizService;

    public function __construct(AIQuizService $aiQuizService)
    {
        $this->aiQuizService = $aiQuizService;
    }

    /**
     * Generate personalized quiz recommendation and create online exam
     *
     * @param Request $request
     * @return JsonResponse
     * @lrd:start
     * @LRDparam course_id required|integer|exists:courses,id
     * @LRDparam num_questions nullable|integer|min:1|max:50
     * @LRDparam time_limit_minutes nullable|integer|min:1|max:300
     * @LRDparam allow_stretch nullable|boolean
     * @lrd:end
     */
    public function generatePersonalizedQuiz(Request $request): JsonResponse
    {
        try {
            // Validate request
            $validator = Validator::make($request->all(), [
                'course_id' => 'required|integer|exists:courses,id',
                'num_questions' => 'nullable|integer|min:1|max:50',
                'time_limit_minutes' => 'nullable|integer|min:1|max:300',
                'allow_stretch' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $courseId = $request->input('course_id');
            $studentId = Auth::id();
            $tenantId = tenant()->id;

            // Prepare options for AI service
            $options = [
                'num_questions' => $request->input('num_questions', 5),
                'time_limit_minutes' => $request->input('time_limit_minutes', 20),
                'allow_stretch' => $request->input('allow_stretch', true),
            ];

            Log::info('Starting personalized quiz generation', [
                'course_id' => $courseId,
                'student_id' => $studentId,
                'tenant_id' => $tenantId,
                'options' => $options
            ]);

            // Call AI service to generate quiz recommendation
            $aiResponse = $this->aiQuizService->generatePersonalizedQuiz(
                $courseId,
                $studentId,
                $tenantId,
                $options
            );

            if (empty($aiResponse) || isset($aiResponse['error'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to generate quiz recommendation',
                    'error' => $aiResponse['recommendation_reasoning'] ?? 'AI service unavailable'
                ], 503);
            }

            // Start database transaction
            return DB::transaction(function () use ($aiResponse, $courseId, $studentId, $options) {

                // Create OnlineExam with AI data
                $onlineExam = $this->createOnlineExamFromAI($aiResponse, $courseId, $studentId, $options);

                // Create StaticQuestions and ExamItems from AI response
                $this->createExamItemsFromAI($onlineExam, $aiResponse);

                // Clear student cache
                $this->aiQuizService->clearStudentRecommendationCache(tenant()->id, $studentId);

                Log::info('Personalized quiz created successfully', [
                    'online_exam_id' => $onlineExam->id,
                    'recommendation_id' => $aiResponse['recommendation_id'],
                    'questions_count' => count($aiResponse['questions'] ?? [])
                ]);

                return response()->json([
                    'success' => true,
                    'data' => [
                        'online_exam_id' => $onlineExam->id,
                        'recommendation_id' => $aiResponse['recommendation_id'],
                        'exam_name' => $onlineExam->name,
                        'questions_count' => count($aiResponse['questions'] ?? []),
                        'estimated_time_minutes' => $aiResponse['estimated_completion_time_minutes'] ?? $options['time_limit_minutes'],
                        'focus_areas' => $aiResponse['focus_areas'] ?? [],
                        'reasoning' => $aiResponse['recommendation_reasoning'] ?? '',
                        'duration_in_seconds' => $onlineExam->duration_in_seconds,
                        'is_published' => $onlineExam->is_published,
                        'show_correct_answers_directly' => $onlineExam->show_correct_answers_directly,
                        'created_at' => $onlineExam->created_at,
                    ],
                    'message' => 'Personalized quiz generated successfully'
                ], 201);
            });

        } catch (Exception $e) {
            Log::error('Error generating personalized quiz', [
                'error' => $e->getMessage(),
                'student_id' => Auth::id(),
                'course_id' => $request->input('course_id'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal server error while generating quiz',
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ], 500);
        }
    }

    /**
     * Create OnlineExam from AI response
     */
    private function createOnlineExamFromAI(array $aiResponse, int $courseId, int $studentId, array $options): OnlineExam
    {
        // Get default education level and exam category
        $educationLevel = EducationLevel::first();
        $examCategory = ExamCategory::first();

        if (!$educationLevel || !$examCategory) {
            throw new Exception('Required education level or exam category not found');
        }

        // Generate exam name from AI reasoning
        $examName = 'AI Quiz: ' . substr($aiResponse['recommendation_reasoning'] ?? 'Personalized Quiz', 0, 100);

        // Determine duration from AI response or options
        $durationMinutes = $aiResponse['estimated_completion_time_minutes'] ?? $options['time_limit_minutes'];
        $durationSeconds = $durationMinutes * 60;

        // Create exam data
        $examData = [
            'name' => $examName,
            'description' => $aiResponse['recommendation_reasoning'] ?? 'AI-generated personalized quiz based on your learning progress',
            'allowed_chances' => 1, // AI quizzes typically allow one attempt
            'duration_in_seconds' => $durationSeconds,
            'min_percentage' => 0, // No minimum percentage for AI quizzes
            'is_published' => true, // Auto-publish AI quizzes
            'show_student_answers_after_finish' => true,
            'show_correct_answers_after_finish' => true,
            'show_correct_answers_directly' => true, // Show immediate feedback
            'show_explanation' => true,
            'question_number' => count($aiResponse['questions'] ?? []),
            'random_questions' => false, // AI already selected specific questions
            'education_level_id' => $educationLevel->id,
            'exam_category_id' => $examCategory->id,
            'course_id' => $courseId,
            'user_id' => $studentId, // Student who requested the quiz
            'start_at' => now(),
            'end_at' => now()->addDays(7), // Valid for 7 days
            'extra_data' => $aiResponse, // Store complete AI response
            'generated_by_ai' => true,
        ];

        return OnlineExam::create($examData);
    }

    /**
     * Create ExamItems and StaticQuestions from AI response
     */
    private function createExamItemsFromAI(OnlineExam $onlineExam, array $aiResponse): void
    {
        $questions = $aiResponse['questions'] ?? [];

        if (empty($questions)) {
            throw new Exception('No questions provided in AI response');
        }

        foreach ($questions as $index => $questionData) {
            $questionId = $questionData['question_id'] ?? null;

            if (!$questionId) {
                Log::warning('Question ID missing in AI response', ['question_data' => $questionData]);
                continue;
            }

            // Verify question exists in database
            $question = Question::find($questionId);
            if (!$question) {
                Log::warning('Question not found in database', ['question_id' => $questionId]);
                continue;
            }

            // Calculate question mark based on difficulty or use default
            $difficulty = $questionData['difficulty'] ?? 0.5;
            $questionMark = $this->calculateQuestionMark($difficulty);

            // Create StaticQuestion
            $staticQuestion = StaticQuestion::create([
                'question_id' => $questionId,
                'question_mark' => $questionMark,
            ]);

            // Create ExamItem linking the exam to the static question
            ExamItem::create([
                'order' => $index + 1,
                'examable_type' => OnlineExam::class,
                'examable_id' => $onlineExam->id,
                'linkable_type' => StaticQuestion::class,
                'linkable_id' => $staticQuestion->id,
            ]);

            Log::debug('Created exam item for AI quiz', [
                'exam_id' => $onlineExam->id,
                'question_id' => $questionId,
                'static_question_id' => $staticQuestion->id,
                'order' => $index + 1,
                'difficulty' => $difficulty,
                'mark' => $questionMark
            ]);
        }
    }

    /**
     * Calculate question mark based on difficulty
     */
    private function calculateQuestionMark(float $difficulty): int
    {
        // Convert difficulty (0.0-1.0) to marks (1-10)
        if ($difficulty <= 0.3) {
            return 1; // Easy questions
        } elseif ($difficulty <= 0.6) {
            return 2; // Medium questions
        } elseif ($difficulty <= 0.8) {
            return 3; // Hard questions
        } else {
            return 5; // Very hard questions
        }
    }
}
