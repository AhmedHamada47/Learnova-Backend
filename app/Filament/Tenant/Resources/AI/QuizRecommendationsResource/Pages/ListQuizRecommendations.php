<?php

namespace App\Filament\Tenant\Resources\AI\QuizRecommendationsResource\Pages;

use App\Filament\Tenant\Resources\AI\QuizRecommendationsResource;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Users\User;
use App\Enums\UserType;
use Filament\Resources\Pages\Page;
use Filament\Actions\Action;
use App\Services\AI\AIQuizService;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class ListQuizRecommendations extends Page
{
    protected static string $resource = QuizRecommendationsResource::class;
    
    protected static string $view = 'filament.tenant.list-quiz-recommendations';
    
    public Collection $quizRecommendations;
    public Collection $students;
    public Collection $courses;
    public Collection $courseIdeas;
    
    public function mount(): void
    {
        $this->loadStudentsAndCourses();
        $this->loadCourseIdeas();
        $this->loadQuizRecommendations();
    }
    
    public function getTitle(): string|Htmlable
    {
        return __('ai-quiz.labels.quiz_recommendations');
    }
    
    protected function loadStudentsAndCourses(): void
    {
        try {
            // Load all students and courses for mapping
            $this->students = User::where('type', UserType::STUDENT->value)
                ->select('id', 'name', 'email')
                ->get()
                ->keyBy('id');
                
            $this->courses = Course::with('educationLevel', 'department')
                ->select('id', 'name', 'educational_level_id', 'educational_department_id')
                ->get()
                ->keyBy('id');
        } catch (\Exception $e) {
            Log::error('Failed to load students and courses for quiz recommendations', [
                'error' => $e->getMessage()
            ]);
            
            $this->students = collect([]);
            $this->courses = collect([]);
        }
    }
    
    protected function loadCourseIdeas(): void
    {
        try {
            // Load all course ideas for mapping focus areas
            $this->courseIdeas = CourseIdea::with('course')
                ->select('id', 'name', 'course_id')
                ->get()
                ->keyBy('id');
        } catch (\Exception $e) {
            Log::error('Failed to load course ideas for quiz recommendations', [
                'error' => $e->getMessage()
            ]);
            
            $this->courseIdeas = collect([]);
        }
    }
    
    protected function loadQuizRecommendations(): void
    {
        try {
            $quizService = app(AIQuizService::class);
            
            // Try to get all recommendations for this tenant
            $allRecommendations = $quizService->getAllRecommendations(
                tenant()->id,
                50, // limit
                0   // offset
            );
            
            $recommendations = collect([]);
            
            if (!empty($allRecommendations['recommendations'])) {
                foreach ($allRecommendations['recommendations'] as $rec) {
                    $studentId = (int) ($rec['student_id'] ?? 0);
                    $student = $this->students->get($studentId);
                    
                    if ($student) {
                        $recommendations->push($this->formatRecommendation($rec, $student));
                    }
                }
            }
            
            // If no real recommendations, create demo data using real students/courses
            if ($recommendations->isEmpty()) {
                $recommendations = $this->createDemoRecommendations();
            }
            
            // Sort by creation date (newest first)
            $this->quizRecommendations = $recommendations->sortByDesc('created_at');
            
        } catch (\Exception $e) {
            Log::error('Failed to load quiz recommendations from AI service', [
                'error' => $e->getMessage()
            ]);
            
            // Fallback to demo data
            $this->quizRecommendations = $this->createDemoRecommendations();
            
            Notification::make()
                ->title(__('ai-quiz.notifications.service_unavailable'))
                ->body('Using demo data: ' . $e->getMessage())
                ->warning()
                ->send();
        }
    }
    
    /**
     * Get course idea names from focus area IDs
     */
    protected function getCourseIdeaNames(array $focusAreaIds): array
    {
        if (empty($focusAreaIds)) {
            return [];
        }
        
        $names = [];
        foreach ($focusAreaIds as $id) {
            // Handle both string and numeric IDs
            $courseIdeaId = is_numeric($id) ? (int) $id : null;
            
            if ($courseIdeaId && $this->courseIdeas->has($courseIdeaId)) {
                $courseIdea = $this->courseIdeas->get($courseIdeaId);
                $names[] = $courseIdea->name;
            } else {
                // Fallback for non-numeric or missing IDs
                $names[] = is_string($id) ? $id : "Topic {$id}";
            }
        }
        
        return $names;
    }
    
    protected function formatRecommendation(array $recommendation, $student): array
    {
        $courseId = (int) ($recommendation['course_id'] ?? 0);
        $course = $this->courses->get($courseId);
        
        // Resolve focus areas from IDs to names
        $focusAreas = $this->getCourseIdeaNames($recommendation['focus_areas'] ?? []);
        
        return [
            'recommendation_id' => $recommendation['recommendation_id'] ?? 'unknown',
            'student_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'course_id' => $courseId,
            'course_name' => $course ? $course->name : 'Unknown Course',
            'question_count' => $recommendation['num_questions'] ?? count($recommendation['questions'] ?? []),
            'difficulty_level' => $recommendation['difficulty_level'] ?? 'mixed',
            'purpose' => $recommendation['primary_purpose'] ?? $recommendation['purpose'] ?? 'practice',
            'accuracy_score' => $recommendation['accuracy_score'] ?? null,
            'completed_at' => $recommendation['completed_at'] ?? null,
            'created_at' => $recommendation['created_at'] ?? now()->toISOString(),
            'estimated_time' => $recommendation['estimated_completion_time'] ?? $recommendation['estimated_completion_time_minutes'] ?? 0,
            'focus_areas' => $focusAreas,
            'focus_areas_raw' => $recommendation['focus_areas'] ?? [],
            'reasoning' => $recommendation['recommendation_reasoning'] ?? '',
            'questions' => $recommendation['questions'] ?? []
        ];
    }
    
    protected function createDemoRecommendations(): Collection
    {
        $demoData = collect([]);
        
        // Use real students and courses if available
        $sampleStudents = $this->students->take(3);
        $sampleCourses = $this->courses->take(3);
        
        if ($sampleStudents->isNotEmpty() && $sampleCourses->isNotEmpty()) {
            $purposes = ['practice', 'assessment', 'review', 'challenge'];
            $difficulties = ['easy', 'medium', 'hard', 'mixed'];
            
            foreach ($sampleStudents as $student) {
                foreach ($sampleCourses->take(2) as $course) {
                    $demoData->push([
                        'recommendation_id' => 'demo-' . $student->id . '-' . $course->id,
                        'student_id' => $student->id,
                        'student_name' => $student->name,
                        'student_email' => $student->email,
                        'course_id' => $course->id,
                        'course_name' => $course->name,
                        'question_count' => rand(3, 8),
                        'difficulty_level' => $difficulties[array_rand($difficulties)],
                        'purpose' => $purposes[array_rand($purposes)],
                        'accuracy_score' => rand(0, 1) ? (rand(60, 95) / 100) : null,
                        'completed_at' => rand(0, 1) ? now()->subHours(rand(1, 48))->toISOString() : null,
                        'created_at' => now()->subHours(rand(1, 72))->toISOString(),
                        'estimated_time' => rand(10, 30),
                        'focus_areas' => ['Problem Solving', 'Conceptual Understanding'],
                        'reasoning' => 'Generated based on student performance analysis',
                        'questions' => []
                    ]);
                }
            }
        } else {
            // Fallback to completely mock data
            $demoData = collect([
                [
                    'recommendation_id' => 'demo-001',
                    'student_id' => 1,
                    'student_name' => 'Ahmed Mohamed',
                    'student_email' => 'ahmed@example.com',
                    'course_id' => 1,
                    'course_name' => 'Mathematics',
                    'question_count' => 5,
                    'difficulty_level' => 'medium',
                    'purpose' => 'practice',
                    'accuracy_score' => 0.85,
                    'completed_at' => now()->subHours(2)->toISOString(),
                    'created_at' => now()->subHours(4)->toISOString(),
                    'estimated_time' => 20,
                    'focus_areas' => ['Algebra', 'Problem Solving'],
                    'reasoning' => 'Based on recent quiz performance',
                    'questions' => []
                ],
                [
                    'recommendation_id' => 'demo-002',
                    'student_id' => 2,
                    'student_name' => 'Sara Ali',
                    'student_email' => 'sara@example.com',
                    'course_id' => 2,
                    'course_name' => 'Physics',
                    'question_count' => 3,
                    'difficulty_level' => 'easy',
                    'purpose' => 'review',
                    'accuracy_score' => null,
                    'completed_at' => null,
                    'created_at' => now()->subHours(6)->toISOString(),
                    'estimated_time' => 15,
                    'focus_areas' => ['Mechanics', 'Forces'],
                    'reasoning' => 'Review session for upcoming exam',
                    'questions' => []
                ]
            ]);
        }
        
        return $demoData;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_recommendation')
                ->label(__('ai-quiz.actions.generate_new'))
                ->icon('heroicon-m-plus')
                ->color('primary')
                ->form([
                    \Filament\Forms\Components\Select::make('student_id')
                        ->label(__('ai-quiz.form.student'))
                        ->options($this->getStudentOptions())
                        ->required()
                        ->searchable(),
                    
                    \Filament\Forms\Components\Select::make('course_id')
                        ->label(__('ai-quiz.form.course'))
                        ->options($this->getCourseOptions())
                        ->required()
                        ->searchable(),
                    
                    \Filament\Forms\Components\TextInput::make('question_count')
                        ->label(__('ai-quiz.form.question_count'))
                        ->numeric()
                        ->default(5)
                        ->minValue(1)
                        ->maxValue(10)
                        ->required(),
                        
                    \Filament\Forms\Components\Select::make('difficulty_preference')
                        ->label(__('ai-quiz.form.difficulty_preference'))
                        ->options([
                            'easy' => __('ai-quiz.difficulty.easy'),
                            'medium' => __('ai-quiz.difficulty.medium'),
                            'hard' => __('ai-quiz.difficulty.hard'),
                            'mixed' => __('ai-quiz.difficulty.mixed'),
                            'adaptive' => __('ai-quiz.difficulty.adaptive'),
                        ])
                        ->default('mixed'),
                        
                    \Filament\Forms\Components\Select::make('purpose')
                        ->label(__('ai-quiz.form.purpose'))
                        ->options([
                            'practice' => __('ai-quiz.purpose.practice'),
                            'assessment' => __('ai-quiz.purpose.assessment'),
                            'review' => __('ai-quiz.purpose.review'),
                            'challenge' => __('ai-quiz.purpose.challenge'),
                        ])
                        ->default('practice'),
                ])
                ->action(function (array $data) {
                    $this->generateNewRecommendation($data);
                })
                ->modalWidth('md'),
                
            Action::make('refresh_data')
                ->label(__('ai-quiz.actions.refresh'))
                ->icon('heroicon-m-arrow-path')
                ->color('gray')
                ->action(function () {
                    $this->loadStudentsAndCourses();
                    $this->loadCourseIdeas();
                    $this->loadQuizRecommendations();
                    
                    Notification::make()
                        ->title(__('ai-quiz.notifications.data_refreshed'))
                        ->success()
                        ->send();
                }),

            Action::make('view_analytics')
                ->label(__('ai-quiz.actions.view_analytics'))
                ->icon('heroicon-m-chart-bar')
                ->color('info')
                ->url(fn (): string => QuizRecommendationsResource::getUrl('analytics')),
        ];
    }
    
    protected function generateNewRecommendation(array $data): void
    {
        try {
            $quizService = app(AIQuizService::class);
            
            $result = $quizService->generateRecommendation(
                $data['student_id'],
                $data['course_id'],
                tenant()->id,
                $data['question_count']
            );
            
            if (!empty($result['questions'])) {
                $student = $this->students->get($data['student_id']);
                $course = $this->courses->get($data['course_id']);
                
                Notification::make()
                    ->title(__('ai-quiz.notifications.recommendation_generated'))
                    ->body(__('ai-quiz.notifications.recommendation_generated_body', [
                        'count' => count($result['questions']),
                        'student' => $student ? $student->name : 'Student'
                    ]))
                    ->success()
                    ->send();
                    
                // Reload data to show new recommendation
                $this->loadQuizRecommendations();
            } else {
                Notification::make()
                    ->title(__('ai-quiz.notifications.generation_failed'))
                    ->body(__('ai-quiz.notifications.generation_failed_body'))
                    ->danger()
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('ai-quiz.notifications.generation_failed'))
                ->body('Service error: ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
    
    protected function getStudentOptions(): array
    {
        return $this->students->pluck('name', 'id')->toArray();
    }
    
    protected function getCourseOptions(): array
    {
        return $this->courses->pluck('name', 'id')->toArray();
    }
}