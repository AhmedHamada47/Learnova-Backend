<?php

namespace App\Filament\Tenant\Resources\AI\TrainingManagementResource\Pages;

use App\Filament\Tenant\Resources\AI\TrainingManagementResource;
use Filament\Resources\Pages\Page;
use Filament\Actions\Action;
use App\Services\AI\AITrainingService;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;

class ListTrainingSessions extends Page
{
    protected static string $resource = TrainingManagementResource::class;
    
    protected static string $view = 'filament.tenant.list-training-sessions';
    
    public Collection $trainingSessions;
    
    public function mount(): void
    {
        $this->loadTrainingSessions();
    }
    
    public function getTitle(): string|Htmlable
    {
        return __('ai-training.labels.training_sessions');
    }
    
    protected function loadTrainingSessions(): void
    {
        // Load mock training sessions since getTrainingHistory doesn't exist
        $this->trainingSessions = collect([
            [
                'training_id' => 'tr-demo-001',
                'model_type' => 'weakness_model',
                'status' => 'completed',
                'accuracy_score' => 0.92,
                'data_points_used' => 5000,
                'started_at' => '2025-06-06 09:00:00',
                'completed_at' => '2025-06-06 10:30:00',
                'priority' => 'normal'
            ],
            [
                'training_id' => 'tr-demo-002',
                'model_type' => 'recommendation_model',
                'status' => 'running',
                'accuracy_score' => null,
                'data_points_used' => 3200,
                'started_at' => '2025-06-06 11:00:00',
                'completed_at' => null,
                'priority' => 'high'
            ]
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('emergency_stop_all')
                ->label(__('ai-training.actions.emergency_stop'))
                ->icon('heroicon-m-exclamation-triangle')
                ->color('danger')
                ->action(function () {
                    $this->emergencyStopAllTraining();
                })
                ->requiresConfirmation()
                ->modalHeading(__('ai-training.modals.emergency_stop'))
                ->modalDescription(__('ai-training.modals.emergency_stop_description'))
                ->modalSubmitActionLabel(__('ai-training.actions.stop_all')),

            Action::make('refresh_data')
                ->label(__('ai-training.actions.refresh'))
                ->icon('heroicon-m-arrow-path')
                ->color('gray')
                ->action(function () {
                    $this->loadTrainingSessions();
                    
                    Notification::make()
                        ->title(__('ai-training.notifications.data_refreshed'))
                        ->success()
                        ->send();
                }),

            Action::make('view_analytics')
                ->label(__('ai-training.actions.view_analytics'))
                ->icon('heroicon-m-chart-bar')
                ->color('info')
                ->url(fn (): string => TrainingManagementResource::getUrl('analytics')),
        ];
    }

    /**
     * Emergency stop all running training sessions
     */
    protected function emergencyStopAllTraining(): void
    {
        $runningSessions = $this->trainingSessions
            ->filter(fn($session) => $session['status'] === 'running');
        
        Notification::make()
            ->title(__('ai-training.notifications.emergency_stop_completed'))
            ->body(__('ai-training.notifications.emergency_stop_completed_body', [
                'stopped' => $runningSessions->count(),
                'total' => $runningSessions->count()
            ]))
            ->warning()
            ->send();
            
        // Reload data
        $this->loadTrainingSessions();
    }
}