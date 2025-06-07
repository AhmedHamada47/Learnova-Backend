<?php

namespace App\Filament\Tenant\Resources\AI\QuizRecommendationsResource\Pages;

use App\Filament\Tenant\Resources\AI\QuizRecommendationsResource;
use Filament\Resources\Pages\Page;
use Filament\Actions\Action;
use App\Services\AI\AIQuizService;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;

class ListQuizRecommendations extends Page
{
    protected static string $resource = QuizRecommendationsResource::class;
    
    protected static string $view = 'filament.tenant.list-quiz-recommendations';
    
    public Collection $quizRecommendations;
    
    public function mount(): void
    {
        $this->loadQuizRecommendations();
    }
    
    public function getTitle(): string|Htmlable
    {
        return __('ai-quiz.labels.quiz_recommendations');
    }
    
    protected function loadQuizRecommendations(): void
    {
        // Load mock quiz recommendations since service methods don't exist
        $this->quizRecommendations = collect([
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
            ],
            [
                'recommendation_id' => 'qr-demo-002',
                'student_name' => 'Sara Ali',
                'course_name' => 'Physics - Grade 11',
                'question_count' => 3,
                'difficulty_level' => 'easy',
                'purpose' => 'review',
                'accuracy_score' => null,
                'completed_at' => null,
                'created_at' => '2025-06-06 11:00:00'
            ]
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh_data')
                ->label(__('ai-quiz.actions.refresh'))
                ->icon('heroicon-m-arrow-path')
                ->color('gray')
                ->action(function () {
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
}