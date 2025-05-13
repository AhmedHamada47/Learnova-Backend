<?php

namespace App\Http\Controllers\Tenant\Examination;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Examination\OfflineExamStudentAnswer;
use App\Models\Tenant\Examination\OnlineExam;
use App\Models\Tenant\Examination\OnlinePassedExam;
use App\Models\Tenant\Examination\OfflineExam;
use App\Models\Tenant\Examination\OfflineExamModel;
use App\Models\Tenant\Users\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;

class StudentAnswersController extends Controller
{
    /**
     * Display a listing of the student's exam answers.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $user = Auth::user();
            
            // Get both online and offline exam results for the current user
            $onlineExams = OnlinePassedExam::with(['onlineExam', 'semester'])
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get();
                
            $offlineExams = OfflineExamStudentAnswer::with(['offlineExamModel.offlineExam', 'student'])
                ->where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->get();
            
            // Format the data for response
            $formattedOnlineExams = $onlineExams->map(function ($exam) {
                return [
                    'id' => $exam->id,
                    'type' => 'online',
                    'exam_name' => $exam->onlineExam->name,
                    'semester' => $exam->semester->name,
                    'percentage' => $exam->student_percentage,
                    'is_finished' => $exam->is_finished,
                    'start_at' => $exam->start_at,
                    'end_at' => $exam->end_at,
                    'created_at' => $exam->created_at,
                ];
            });
            
            $formattedOfflineExams = $offlineExams->map(function ($exam) {
                return [
                    'id' => $exam->id,
                    'type' => 'offline',
                    'exam_name' => $exam->offlineExamModel->offlineExam->name,
                    'model_code' => $exam->offlineExamModel->model_code,
                    'awarded_mark' => $exam->student_awarded_mark,
                    'total_mark' => $exam->offlineExamModel->offlineExam->total_marks,
                    'percentage' => ($exam->student_awarded_mark / $exam->offlineExamModel->offlineExam->total_marks) * 100,
                    'created_at' => $exam->created_at,
                ];
            });
            
            // Combine and sort by date
            $allExams = $formattedOnlineExams->concat($formattedOfflineExams)
                ->sortByDesc('created_at')
                ->values()
                ->all();
            
            return response()->json([
                'success' => true,
                'data' => $allExams,
                'message' => 'Student exam answers retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve student exam answers',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display details of a specific online exam result.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function showOnlineExam(int $id): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $exam = OnlinePassedExam::with([
                'onlineExam', 
                'semester',
                'onlineExam.examItems.linkable.question.choices'
            ])
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->first();
            
            if (!$exam) {
                return response()->json([
                    'success' => false,
                    'message' => 'Exam result not found or not authorized'
                ], 404);
            }
            
            // Format the data for response
            $examData = [
                'id' => $exam->id,
                'exam_name' => $exam->onlineExam->name,
                'semester' => $exam->semester->name,
                'percentage' => $exam->student_percentage,
                'is_finished' => $exam->is_finished,
                'start_at' => $exam->start_at,
                'end_at' => $exam->end_at,
                'show_answers' => $exam->is_answers_available,
                'items' => $exam->onlineExam->examItems->map(function ($item) {
                    $data = [
                        'id' => $item->id,
                        'order' => $item->order,
                    ];
                    
                    if ($item->linkable_type === 'App\\Models\\Tenant\\Examination\\StaticQuestion') {
                        $question = $item->linkable->question;
                        $data['question'] = [
                            'id' => $question->id,
                            'text' => $question->text,
                            'type' => $question->type,
                            'hardness' => $question->hardness,
                            'explanation' => $question->explanation_text,
                        ];
                        
                        if ($question->type === 'multiple_choice' || $question->type === 'true_false') {
                            $data['question']['choices'] = $question->choices->map(function ($choice) {
                                return [
                                    'id' => $choice->id,
                                    'text' => $choice->text,
                                    'is_correct' => $choice->is_correct,
                                ];
                            });
                        }
                    }
                    
                    return $data;
                }),
            ];
            
            return response()->json([
                'success' => true,
                'data' => $examData,
                'message' => 'Online exam details retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve online exam details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display details of a specific offline exam result.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function showOfflineExam(int $id): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $exam = OfflineExamStudentAnswer::with(['offlineExamModel.offlineExam', 'offlineExamModel.questions.question.choices'])
                ->where('id', $id)
                ->where('user_id', $user->id)
                ->first();
            
            if (!$exam) {
                return response()->json([
                    'success' => false,
                    'message' => 'Exam result not found or not authorized'
                ], 404);
            }
            
            // Format the data for response
            $examData = [
                'id' => $exam->id,
                'exam_name' => $exam->offlineExamModel->offlineExam->name,
                'model_code' => $exam->offlineExamModel->model_code,
                'awarded_mark' => $exam->student_awarded_mark,
                'total_mark' => $exam->offlineExamModel->offlineExam->total_marks,
                'percentage' => ($exam->student_awarded_mark / $exam->offlineExamModel->offlineExam->total_marks) * 100,
                'examine_at' => $exam->offlineExamModel->offlineExam->examine_at,
                'questions' => $exam->offlineExamModel->questions->map(function ($questionItem) {
                    $question = $questionItem->question;
                    $data = [
                        'id' => $question->id,
                        'text' => $question->text,
                        'type' => $question->type,
                        'hardness' => $question->hardness,
                        'max_mark' => $questionItem->max_mark,
                        'explanation' => $question->explanation_text,
                    ];
                    
                    if ($question->type === 'multiple_choice' || $question->type === 'true_false') {
                        $data['choices'] = $question->choices->map(function ($choice) {
                            return [
                                'id' => $choice->id,
                                'text' => $choice->text,
                                'is_correct' => $choice->is_correct,
                            ];
                        });
                    }
                    
                    return $data;
                }),
            ];
            
            return response()->json([
                'success' => true,
                'data' => $examData,
                'message' => 'Offline exam details retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve offline exam details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Submit answers for an online exam.
     *
     * @param Request $request
     * @param int $examId
     * @return JsonResponse
     */
    public function submitOnlineExamAnswers(Request $request, int $examId): JsonResponse
    {
        try {
            $user = Auth::user();
            
            // Validate the request
            $validator = Validator::make($request->all(), [
                'answers' => 'required|array',
                'answers.*.question_id' => 'required|integer|exists:questions,id',
                'answers.*.selected_choice_id' => 'nullable|integer|exists:choices,id',
                'answers.*.essay_answer' => 'nullable|string',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            // Check if the exam exists and is available
            $onlineExam = OnlineExam::findOrFail($examId);
            
            // Find or create an OnlinePassedExam record
            $passedExam = OnlinePassedExam::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'online_exam_id' => $examId,
                    'is_finished' => false
                ],
                [
                    'current_student_chance' => 1,
                    'student_total_chance' => $onlineExam->allowed_chances,
                    'student_percentage' => 0,
                    'semester_id' => \App\Models\Tenant\Education\EducationSemester::where('active', true)->first()->id,
                    'start_at' => now(),
                ]
            );
            
            // Check if the exam is already finished
            if ($passedExam->is_finished) {
                return response()->json([
                    'success' => false,
                    'message' => 'This exam attempt is already finished'
                ], 400);
            }
            
            // Check if the exam has expired (time limit exceeded)
            if ($passedExam->start_at && $onlineExam->duration_in_seconds > 0) {
                $endTime = $passedExam->start_at->addSeconds($onlineExam->duration_in_seconds);
                if (now() > $endTime) {
                    // Mark as finished if time expired
                    $passedExam->is_finished = true;
                    $passedExam->end_at = $endTime;
                    $passedExam->save();
                    
                    return response()->json([
                        'success' => false,
                        'message' => 'Exam time has expired'
                    ], 400);
                }
            }
            
            // Process the answers and calculate score
            $totalQuestions = count($request->answers);
            $correctAnswers = 0;
            
            foreach ($request->answers as $answer) {
                $question = \App\Models\Tenant\Examination\Question::find($answer['question_id']);
                
                if ($question) {
                    // For multiple choice and true/false questions
                    if (in_array($question->type, ['multiple_choice', 'true_false']) && isset($answer['selected_choice_id'])) {
                        $choice = \App\Models\Tenant\Examination\Choice::find($answer['selected_choice_id']);
                        if ($choice && $choice->is_correct) {
                            $correctAnswers++;
                        }
                    }
                    
                    // For essay questions with keywords
                    if ($question->type === 'keywords_essay' && isset($answer['essay_answer'])) {
                        $keywords = $question->extra_info['keywords'] ?? [];
                        $matchCount = 0;
                        
                        foreach ($keywords as $keyword) {
                            if (stripos($answer['essay_answer'], $keyword) !== false) {
                                $matchCount++;
                            }
                        }
                        
                        // If at least half of the keywords match, consider it partially correct
                        if (count($keywords) > 0 && $matchCount / count($keywords) >= 0.5) {
                            $correctAnswers += 0.5;
                        }
                        
                        // If all keywords match, consider it fully correct
                        if (count($keywords) > 0 && $matchCount === count($keywords)) {
                            $correctAnswers += 0.5; // To make it a full point
                        }
                    }
                }
            }
            
            // Calculate percentage
            $percentage = $totalQuestions > 0 ? ($correctAnswers / $totalQuestions) * 100 : 0;
            
            // Update the passed exam record
            $passedExam->student_percentage = $percentage;
            $passedExam->is_finished = true;
            $passedExam->end_at = now();
            
            // Determine if answers are available to the student
            $passedExam->is_answers_available = $onlineExam->show_student_answers_after_finish || 
                                              ($onlineExam->show_correct_answers_after_finish && $percentage >= $onlineExam->min_percentage);
            
            $passedExam->save();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'correct_answers' => $correctAnswers,
                    'total_questions' => $totalQuestions,
                    'percentage' => $percentage,
                    'passed' => $percentage >= $onlineExam->min_percentage,
                ],
                'message' => 'Exam submitted successfully'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit exam answers',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get student statistics for exams.
     *
     * @return JsonResponse
     */
    public function getStatistics(): JsonResponse
    {
        try {
            $user = Auth::user();
            
            // Get online exam statistics
            $onlineExamStats = OnlinePassedExam::where('user_id', $user->id)
                ->where('is_finished', true)
                ->get();
            
            $totalOnlineExams = $onlineExamStats->count();
            $passedOnlineExams = $onlineExamStats->where('student_percentage', '>=', 60)->count();
            $avgOnlinePercentage = $totalOnlineExams > 0 ? $onlineExamStats->avg('student_percentage') : 0;
            
            // Get offline exam statistics
            $offlineExamStats = OfflineExamStudentAnswer::with('offlineExamModel.offlineExam')
                ->where('user_id', $user->id)
                ->get();
            
            $totalOfflineExams = $offlineExamStats->count();
            $passedOfflineExams = $offlineExamStats->filter(function ($exam) {
                $totalMarks = $exam->offlineExamModel->offlineExam->total_marks;
                return ($exam->student_awarded_mark / $totalMarks) * 100 >= 60;
            })->count();
            
            $avgOfflinePercentage = 0;
            if ($totalOfflineExams > 0) {
                $totalPercentage = $offlineExamStats->sum(function ($exam) {
                    $totalMarks = $exam->offlineExamModel->offlineExam->total_marks;
                    return ($exam->student_awarded_mark / $totalMarks) * 100;
                });
                $avgOfflinePercentage = $totalPercentage / $totalOfflineExams;
            }
            
            // Create statistics data
            $stats = [
                'online_exams' => [
                    'total' => $totalOnlineExams,
                    'passed' => $passedOnlineExams,
                    'failed' => $totalOnlineExams - $passedOnlineExams,
                    'average_percentage' => round($avgOnlinePercentage, 2),
                    'pass_rate' => $totalOnlineExams > 0 ? round(($passedOnlineExams / $totalOnlineExams) * 100, 2) : 0,
                ],
                'offline_exams' => [
                    'total' => $totalOfflineExams,
                    'passed' => $passedOfflineExams,
                    'failed' => $totalOfflineExams - $passedOfflineExams,
                    'average_percentage' => round($avgOfflinePercentage, 2),
                    'pass_rate' => $totalOfflineExams > 0 ? round(($passedOfflineExams / $totalOfflineExams) * 100, 2) : 0,
                ],
                'overall' => [
                    'total' => $totalOnlineExams + $totalOfflineExams,
                    'passed' => $passedOnlineExams + $passedOfflineExams,
                    'failed' => ($totalOnlineExams - $passedOnlineExams) + ($totalOfflineExams - $passedOfflineExams),
                    'average_percentage' => ($totalOnlineExams + $totalOfflineExams) > 0 
                        ? round((($avgOnlinePercentage * $totalOnlineExams) + ($avgOfflinePercentage * $totalOfflineExams)) / 
                            ($totalOnlineExams + $totalOfflineExams), 2)
                        : 0,
                    'pass_rate' => ($totalOnlineExams + $totalOfflineExams) > 0 
                        ? round((($passedOnlineExams + $passedOfflineExams) / ($totalOnlineExams + $totalOfflineExams)) * 100, 2)
                        : 0,
                ]
            ];
            
            return response()->json([
                'success' => true,
                'data' => $stats,
                'message' => 'Student exam statistics retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve student exam statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
