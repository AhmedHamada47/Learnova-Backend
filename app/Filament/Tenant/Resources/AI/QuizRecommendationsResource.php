<?php

namespace App\Filament\Tenant\Resources\AI;

use App\Filament\Tenant\Resources\AI\QuizRecommendationsResource\Pages;
use App\Services\AI\AIQuizService;
use App\Enums\UserType;
use Filament\Resources\Resource;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class QuizRecommendationsResource extends Resource
{
    protected static ?string $model = null; // We don't use a traditional model
    
    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    
    protected static ?string $navigationGroup = 'AI Analytics';
    
    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('ai-quiz.navigation.quiz_recommendations');
    }

    public static function getModelLabel(): string
    {
        return __('ai-quiz.labels.quiz_recommendation');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ai-quiz.labels.quiz_recommendations');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuizRecommendations::route('/'),
            'analytics' => Pages\QuizRecommendationsAnalytics::route('/analytics'),
        ];
    }

    /**
     * Get course options for filtering
     */
    protected static function getCourseOptions(): array
    {
        // In a real implementation, get actual courses from the database
        // For now, return some mock courses
        return [
            1 => 'Mathematics - Grade 10',
            2 => 'Physics - Grade 11', 
            3 => 'Chemistry - Grade 12',
            4 => 'Biology - Grade 10',
        ];
    }

    /**
     * Get student options for form
     */
    protected static function getStudentOptions(): array
    {
        // In a real implementation, get actual students from the database
        // For now, return some mock students
        return [
            45 => 'Ahmed Mohamed',
            46 => 'Sara Ali',
            47 => 'Mohamed Hassan',
            48 => 'Fatima Nasser',
        ];
    }

    /**
     * Get instructor's courses
     */
    protected static function getInstructorCourses(int $userId): array
    {
        // In a real implementation, get courses taught by this instructor
        return [1, 2, 3, 4]; // Mock data
    }

    /**
     * Generate new recommendation
     */
    public static function generateNewRecommendation(array $data): void
    {
        $quizService = app(AIQuizService::class);
        
        $result = $quizService->generateRecommendation(
            $data['student_id'],
            $data['course_id'],
            tenant()->id,
            $data['question_count']
        );
        
        if ($result && !empty($result['questions'])) {
            Notification::make()
                ->title(__('ai-quiz.notifications.recommendation_generated'))
                ->body(__('ai-quiz.notifications.recommendation_generated_body', [
                    'count' => count($result['questions']),
                    'student' => static::getStudentOptions()[$data['student_id']] ?? 'Student'
                ]))
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title(__('ai-quiz.notifications.generation_failed'))
                ->body(__('ai-quiz.notifications.generation_failed_body'))
                ->danger()
                ->send();
        }
    }

    /**
     * Regenerate existing recommendation
     */
    public static function regenerateRecommendation(array $record, array $data): void
    {
        $quizService = app(AIQuizService::class);
        
        $result = $quizService->generateRecommendation(
            $record['student_id'],
            $record['course_id'],
            tenant()->id,
            $data['question_count']
        );
        
        if ($result && !empty($result['questions'])) {
            Notification::make()
                ->title(__('ai-quiz.notifications.recommendation_regenerated'))
                ->body(__('ai-quiz.notifications.recommendation_regenerated_body', [
                    'count' => count($result['questions'])
                ]))
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title(__('ai-quiz.notifications.regeneration_failed'))
                ->body(__('ai-quiz.notifications.regeneration_failed_body'))
                ->danger()
                ->send();
        }
    }

    /**
     * Export selected recommendations
     */
    public static function exportRecommendations(Collection $records): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function () use ($records) {
            echo "Recommendation ID,Student,Course,Questions,Difficulty,Purpose,Accuracy,Status,Created At\n";
            
            foreach ($records as $record) {
                $accuracy = isset($record['accuracy_score']) 
                    ? number_format($record['accuracy_score'] * 100, 1) . '%'
                    : 'Pending';
                    
                $status = $record['completed_at'] ? 'Completed' : 'Pending';
                
                echo sprintf(
                    "%s,\"%s\",\"%s\",%s,%s,%s,%s,%s,%s\n",
                    $record['recommendation_id'],
                    $record['student_name'],
                    $record['course_name'],
                    $record['question_count'],
                    $record['difficulty_level'] ?? 'mixed',
                    $record['purpose'] ?? 'practice',
                    $accuracy,
                    $status,
                    $record['created_at']
                );
            }
        }, 'quiz-recommendations-' . date('Y-m-d') . '.csv');
    }

    /**
     * Export all recommendations
     */
    public static function exportAllRecommendations(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        // Since we don't have actual data from the service, create mock data for export
        $mockRecommendations = collect([
            [
                'recommendation_id' => 'qr-demo-001',
                'student_name' => 'Ahmed Mohamed',
                'course_name' => 'Mathematics - Grade 10',
                'question_count' => 5,
                'difficulty_level' => 'medium',
                'purpose' => 'practice',
                'accuracy_score' => 0.85,
                'completed_at' => '2025-06-06 10:30:00',
                'created_at' => '2025-06-06 09:00:00'
            ]
        ]);
        
        return static::exportRecommendations($mockRecommendations);
    }

    /**
     * Delete recommendations
     */
    public static function deleteRecommendations(Collection $records): void
    {
        // In a real implementation, this would delete from the AI service
        Notification::make()
            ->title(__('ai-quiz.notifications.recommendations_deleted'))
            ->body(__('ai-quiz.notifications.recommendations_deleted_body', [
                'count' => $records->count()
            ]))
            ->success()
            ->send();
    }

    /**
     * Check if user can access this resource
     */
    public static function canAccess(): bool
    {
        $user = Auth::user();
        
        return $user && in_array($user->type, [
            UserType::MODERATOR->value,
            UserType::INSTRUCTOR->value,
        ]);
    }

    /**
     * Get navigation badge
     */
    public static function getNavigationBadge(): ?string
    {
        try {
            $quizService = app(AIQuizService::class);
            $stats = $quizService->getStatistics(tenant()->id);
            
            $pendingCount = $stats['pending_recommendations'] ?? 0;
            return $pendingCount > 0 ? (string) $pendingCount : null;
        } catch (\Exception $e) {
            // If service is unavailable, don't show badge
            return null;
        }
    }

    /**
     * Get navigation badge color
     */
    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }
}
