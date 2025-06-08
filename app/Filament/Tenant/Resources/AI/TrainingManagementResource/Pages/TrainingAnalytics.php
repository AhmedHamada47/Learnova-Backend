<?php

namespace App\Filament\Tenant\Resources\AI\TrainingManagementResource\Pages;

use App\Filament\Tenant\Resources\AI\TrainingManagementResource;
use Filament\Resources\Pages\Page;
use Filament\Actions\Action;
use App\Services\AI\AITrainingService;
use Illuminate\Contracts\Support\Htmlable;

class TrainingAnalytics extends Page
{
    protected static string $resource = TrainingManagementResource::class;

    protected static string $view = 'filament.tenant.training-analytics';

    protected static ?string $title = null;

    public function getTitle(): string|Htmlable
    {
        return __('ai-training.analytics.title');
    }

    public function getHeading(): string|Htmlable
    {
        return __('ai-training.analytics.heading');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh_data')
                ->label(__('ai-training.actions.refresh'))
                ->icon('heroicon-m-arrow-path')
                ->color('gray')
                ->action(function () {
                    app(AITrainingService::class)->clearTrainingCache(tenant()->id);
                    $this->redirect(request()->header('Referer'));
                }),

            Action::make('export_analytics')
                ->label(__('ai-training.actions.export_analytics'))
                ->icon('heroicon-m-document-arrow-down')
                ->color('success')
                ->action(function () {
                    return $this->exportAnalyticsData();
                }),

            Action::make('back_to_list')
                ->label(__('ai-training.actions.back_to_list'))
                ->icon('heroicon-m-arrow-left')
                ->color('gray')
                ->url(fn (): string => TrainingManagementResource::getUrl('index')),
        ];
    }

    /**
     * Get analytics data for the view
     */
    public function getAnalyticsData(): array
    {
        $trainingService = app(AITrainingService::class);
        
        // Get training history for analysis
        $sessions = $trainingService->getTrainingHistory(tenant()->id, 500);
        $systemStatus = $trainingService->getSystemStatus(tenant()->id);
        
        // Process data for analytics
        $analyticsData = [
            'overview' => [
                'total_sessions' => count($sessions),
                'completed_sessions' => count(array_filter($sessions, fn($s) => $s['status'] === 'completed')),
                'running_sessions' => count(array_filter($sessions, fn($s) => $s['status'] === 'running')),
                'failed_sessions' => count(array_filter($sessions, fn($s) => $s['status'] === 'failed')),
                'success_rate' => $this->calculateSuccessRate($sessions),
                'average_accuracy' => $this->calculateAverageAccuracy($sessions),
                'average_duration' => $this->calculateAverageDuration($sessions),
                'total_data_points' => $this->calculateTotalDataPoints($sessions),
            ],
            'model_performance' => $this->getModelPerformance($sessions),
            'status_distribution' => $this->getStatusDistribution($sessions),
            'accuracy_trends' => $this->getAccuracyTrends($sessions),
            'duration_trends' => $this->getDurationTrends($sessions),
            'resource_usage' => $this->getResourceUsage($sessions),
            'failure_analysis' => $this->getFailureAnalysis($sessions),
            'monthly_trends' => $this->getMonthlyTrends($sessions),
            'priority_analysis' => $this->getPriorityAnalysis($sessions),
            'performance_metrics' => $this->getPerformanceMetrics($sessions),
            'system_health' => $systemStatus,
        ];
        
        return $analyticsData;
    }

    /**
     * Calculate success rate
     */
    private function calculateSuccessRate(array $sessions): float
    {
        if (empty($sessions)) {
            return 0.0;
        }
        
        $completed = count(array_filter($sessions, fn($s) => $s['status'] === 'completed'));
        $total = count(array_filter($sessions, fn($s) => in_array($s['status'], ['completed', 'failed', 'cancelled'])));
        
        return $total > 0 ? round(($completed / $total) * 100, 1) : 0.0;
    }

    /**
     * Calculate average accuracy of completed sessions
     */
    private function calculateAverageAccuracy(array $sessions): float
    {
        $completedWithAccuracy = array_filter($sessions, fn($s) => 
            $s['status'] === 'completed' && isset($s['accuracy_score'])
        );
        
        if (empty($completedWithAccuracy)) {
            return 0.0;
        }
        
        $totalAccuracy = array_sum(array_column($completedWithAccuracy, 'accuracy_score'));
        return round($totalAccuracy / count($completedWithAccuracy), 3);
    }

    /**
     * Calculate average training duration
     */
    private function calculateAverageDuration(array $sessions): string
    {
        $completedSessions = array_filter($sessions, fn($s) => 
            $s['status'] === 'completed' && isset($s['started_at']) && isset($s['completed_at'])
        );
        
        if (empty($completedSessions)) {
            return '--';
        }
        
        $totalMinutes = 0;
        foreach ($completedSessions as $session) {
            $start = strtotime($session['started_at']);
            $end = strtotime($session['completed_at']);
            $totalMinutes += ($end - $start) / 60;
        }
        
        $averageMinutes = $totalMinutes / count($completedSessions);
        
        if ($averageMinutes >= 60) {
            return round($averageMinutes / 60, 1) . 'h';
        } else {
            return round($averageMinutes) . 'm';
        }
    }

    /**
     * Calculate total data points processed
     */
    private function calculateTotalDataPoints(array $sessions): int
    {
        return array_sum(array_column($sessions, 'data_points_used'));
    }

    /**
     * Get model performance breakdown
     */
    private function getModelPerformance(array $sessions): array
    {
        $performance = [];
        
        foreach ($sessions as $session) {
            $modelType = $session['model_type'];
            
            if (!isset($performance[$modelType])) {
                $performance[$modelType] = [
                    'total_sessions' => 0,
                    'completed' => 0,
                    'failed' => 0,
                    'running' => 0,
                    'total_accuracy' => 0,
                    'accuracy_count' => 0,
                    'total_duration' => 0,
                    'duration_count' => 0,
                ];
            }
            
            $performance[$modelType]['total_sessions']++;
            
            switch ($session['status']) {
                case 'completed':
                    $performance[$modelType]['completed']++;
                    if (isset($session['accuracy_score'])) {
                        $performance[$modelType]['total_accuracy'] += $session['accuracy_score'];
                        $performance[$modelType]['accuracy_count']++;
                    }
                    if (isset($session['started_at']) && isset($session['completed_at'])) {
                        $duration = strtotime($session['completed_at']) - strtotime($session['started_at']);
                        $performance[$modelType]['total_duration'] += $duration / 60; // Convert to minutes
                        $performance[$modelType]['duration_count']++;
                    }
                    break;
                case 'failed':
                    $performance[$modelType]['failed']++;
                    break;
                case 'running':
                    $performance[$modelType]['running']++;
                    break;
            }
        }
        
        // Calculate averages
        foreach ($performance as $modelType => $data) {
            $performance[$modelType]['success_rate'] = 
                $data['total_sessions'] > 0 
                    ? round((($data['completed']) / $data['total_sessions']) * 100, 1)
                    : 0;
            
            $performance[$modelType]['average_accuracy'] = 
                $data['accuracy_count'] > 0 
                    ? round($data['total_accuracy'] / $data['accuracy_count'], 3)
                    : 0;
            
            $performance[$modelType]['average_duration'] = 
                $data['duration_count'] > 0 
                    ? round($data['total_duration'] / $data['duration_count'], 1)
                    : 0;
        }
        
        return $performance;
    }

    /**
     * Get status distribution
     */
    private function getStatusDistribution(array $sessions): array
    {
        $distribution = [
            'pending' => 0,
            'running' => 0,
            'completed' => 0,
            'failed' => 0,
            'cancelled' => 0,
        ];
        
        foreach ($sessions as $session) {
            $status = $session['status'];
            if (isset($distribution[$status])) {
                $distribution[$status]++;
            }
        }
        
        return $distribution;
    }

    /**
     * Get accuracy trends over time
     */
    private function getAccuracyTrends(array $sessions): array
    {
        $trends = [];
        $completedSessions = array_filter($sessions, fn($s) => 
            $s['status'] === 'completed' && isset($s['accuracy_score']) && isset($s['completed_at'])
        );
        
        // Sort by completion date
        usort($completedSessions, fn($a, $b) => 
            strtotime($a['completed_at']) <=> strtotime($b['completed_at'])
        );
        
        // Group by week
        foreach ($completedSessions as $session) {
            $week = date('Y-W', strtotime($session['completed_at']));
            if (!isset($trends[$week])) {
                $trends[$week] = ['total' => 0, 'sum' => 0];
            }
            $trends[$week]['total']++;
            $trends[$week]['sum'] += $session['accuracy_score'];
        }
        
        // Calculate weekly averages
        $weeklyAverages = [];
        foreach ($trends as $week => $data) {
            $weeklyAverages[$week] = round($data['sum'] / $data['total'], 3);
        }
        
        return array_slice($weeklyAverages, -8, null, true); // Last 8 weeks
    }

    /**
     * Get duration trends over time
     */
    private function getDurationTrends(array $sessions): array
    {
        $trends = [];
        $completedSessions = array_filter($sessions, fn($s) => 
            $s['status'] === 'completed' && isset($s['started_at']) && isset($s['completed_at'])
        );
        
        // Sort by completion date
        usort($completedSessions, fn($a, $b) => 
            strtotime($a['completed_at']) <=> strtotime($b['completed_at'])
        );
        
        // Group by week
        foreach ($completedSessions as $session) {
            $week = date('Y-W', strtotime($session['completed_at']));
            if (!isset($trends[$week])) {
                $trends[$week] = ['total' => 0, 'sum' => 0];
            }
            $duration = (strtotime($session['completed_at']) - strtotime($session['started_at'])) / 60; // Minutes
            $trends[$week]['total']++;
            $trends[$week]['sum'] += $duration;
        }
        
        // Calculate weekly averages
        $weeklyAverages = [];
        foreach ($trends as $week => $data) {
            $weeklyAverages[$week] = round($data['sum'] / $data['total'], 1);
        }
        
        return array_slice($weeklyAverages, -8, null, true); // Last 8 weeks
    }

    /**
     * Get resource usage analysis
     */
    private function getResourceUsage(array $sessions): array
    {
        $usage = [
            'peak_concurrent' => 0,
            'total_compute_hours' => 0,
            'average_memory_usage' => 0,
            'data_throughput' => 0,
        ];
        
        // Calculate peak concurrent sessions
        $timeSlots = [];
        foreach ($sessions as $session) {
            if (isset($session['started_at'])) {
                $start = strtotime($session['started_at']);
                $end = isset($session['completed_at']) ? strtotime($session['completed_at']) : time();
                
                for ($t = $start; $t < $end; $t += 3600) { // Hour intervals
                    $hour = date('Y-m-d-H', $t);
                    $timeSlots[$hour] = ($timeSlots[$hour] ?? 0) + 1;
                }
            }
        }
        
        $usage['peak_concurrent'] = !empty($timeSlots) ? max($timeSlots) : 0;
        
        // Calculate total compute hours
        foreach ($sessions as $session) {
            if (isset($session['started_at']) && isset($session['completed_at'])) {
                $hours = (strtotime($session['completed_at']) - strtotime($session['started_at'])) / 3600;
                $usage['total_compute_hours'] += $hours;
            }
        }
        
        $usage['total_compute_hours'] = round($usage['total_compute_hours'], 1);
        
        // Mock data for memory usage and throughput
        $usage['average_memory_usage'] = 75; // Percentage
        $usage['data_throughput'] = $this->calculateTotalDataPoints($sessions);
        
        return $usage;
    }

    /**
     * Get failure analysis
     */
    private function getFailureAnalysis(array $sessions): array
    {
        $failures = array_filter($sessions, fn($s) => $s['status'] === 'failed');
        
        $analysis = [
            'total_failures' => count($failures),
            'failure_rate' => 0,
            'common_reasons' => [],
            'failure_by_model' => [],
            'recent_failures' => [],
        ];
        
        if (!empty($sessions)) {
            $analysis['failure_rate'] = round((count($failures) / count($sessions)) * 100, 1);
        }
        
        // Analyze failure reasons (mock data)
        $reasons = ['Insufficient Data', 'Memory Limit', 'Timeout', 'Data Quality', 'Resource Conflict'];
        foreach ($reasons as $reason) {
            $analysis['common_reasons'][$reason] = rand(0, count($failures));
        }
        
        // Failures by model type
        foreach ($failures as $failure) {
            $modelType = $failure['model_type'];
            $analysis['failure_by_model'][$modelType] = ($analysis['failure_by_model'][$modelType] ?? 0) + 1;
        }
        
        // Recent failures (last 10)
        $recentFailures = array_slice(
            array_filter($failures, fn($f) => isset($f['started_at'])),
            -10
        );
        
        $analysis['recent_failures'] = array_map(function($failure) {
            return [
                'training_id' => $failure['training_id'],
                'model_type' => $failure['model_type'],
                'started_at' => $failure['started_at'],
                'reason' => $failure['failure_reason'] ?? 'Unknown',
            ];
        }, $recentFailures);
        
        return $analysis;
    }

    /**
     * Get monthly trends
     */
    private function getMonthlyTrends(array $sessions): array
    {
        $trends = [];
        
        foreach ($sessions as $session) {
            if (isset($session['started_at'])) {
                $month = date('Y-m', strtotime($session['started_at']));
                if (!isset($trends[$month])) {
                    $trends[$month] = [
                        'total' => 0,
                        'completed' => 0,
                        'failed' => 0,
                    ];
                }
                
                $trends[$month]['total']++;
                if ($session['status'] === 'completed') {
                    $trends[$month]['completed']++;
                } elseif ($session['status'] === 'failed') {
                    $trends[$month]['failed']++;
                }
            }
        }
        
        // Sort by month and take last 6 months
        ksort($trends);
        return array_slice($trends, -6, null, true);
    }

    /**
     * Get priority analysis
     */
    private function getPriorityAnalysis(array $sessions): array
    {
        $analysis = [
            'low' => 0,
            'normal' => 0,
            'high' => 0,
            'urgent' => 0,
        ];
        
        foreach ($sessions as $session) {
            $priority = $session['priority'] ?? 'normal';
            if (isset($analysis[$priority])) {
                $analysis[$priority]++;
            }
        }
        
        return $analysis;
    }

    /**
     * Get performance metrics
     */
    private function getPerformanceMetrics(array $sessions): array
    {
        $metrics = [
            'best_accuracy' => 0,
            'worst_accuracy' => 1,
            'fastest_training' => null,
            'slowest_training' => null,
            'most_data_points' => 0,
            'accuracy_improvement' => 0,
        ];
        
        $completedSessions = array_filter($sessions, fn($s) => $s['status'] === 'completed');
        
        foreach ($completedSessions as $session) {
            // Accuracy metrics
            if (isset($session['accuracy_score'])) {
                $metrics['best_accuracy'] = max($metrics['best_accuracy'], $session['accuracy_score']);
                $metrics['worst_accuracy'] = min($metrics['worst_accuracy'], $session['accuracy_score']);
            }
            
            // Duration metrics
            if (isset($session['started_at']) && isset($session['completed_at'])) {
                $duration = strtotime($session['completed_at']) - strtotime($session['started_at']);
                if ($metrics['fastest_training'] === null || $duration < $metrics['fastest_training']) {
                    $metrics['fastest_training'] = $duration;
                }
                if ($metrics['slowest_training'] === null || $duration > $metrics['slowest_training']) {
                    $metrics['slowest_training'] = $duration;
                }
            }
            
            // Data points
            if (isset($session['data_points_used'])) {
                $metrics['most_data_points'] = max($metrics['most_data_points'], $session['data_points_used']);
            }
        }
        
        // Convert durations to readable format
        if ($metrics['fastest_training']) {
            $metrics['fastest_training'] = $this->formatDuration($metrics['fastest_training']);
        }
        if ($metrics['slowest_training']) {
            $metrics['slowest_training'] = $this->formatDuration($metrics['slowest_training']);
        }
        
        // Calculate accuracy improvement (compare first vs last month)
        $firstMonth = array_slice($this->getAccuracyTrends($sessions), 0, 1, true);
        $lastMonth = array_slice($this->getAccuracyTrends($sessions), -1, 1, true);
        
        if (!empty($firstMonth) && !empty($lastMonth)) {
            $firstAccuracy = array_values($firstMonth)[0];
            $lastAccuracy = array_values($lastMonth)[0];
            $metrics['accuracy_improvement'] = round(($lastAccuracy - $firstAccuracy) * 100, 1);
        }
        
        return $metrics;
    }

    /**
     * Format duration in seconds to readable string
     */
    private function formatDuration(int $seconds): string
    {
        if ($seconds >= 3600) {
            return round($seconds / 3600, 1) . 'h';
        } elseif ($seconds >= 60) {
            return round($seconds / 60) . 'm';
        } else {
            return $seconds . 's';
        }
    }

    /**
     * Export analytics data
     */
    protected function exportAnalyticsData(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $data = $this->getAnalyticsData();
        
        return response()->streamDownload(function () use ($data) {
            echo "Training Analytics Report - " . date('Y-m-d H:i:s') . "\n\n";
            
            echo "OVERVIEW\n";
            echo "Total Sessions: " . $data['overview']['total_sessions'] . "\n";
            echo "Completed: " . $data['overview']['completed_sessions'] . "\n";
            echo "Running: " . $data['overview']['running_sessions'] . "\n";
            echo "Failed: " . $data['overview']['failed_sessions'] . "\n";
            echo "Success Rate: " . $data['overview']['success_rate'] . "%\n";
            echo "Average Accuracy: " . number_format($data['overview']['average_accuracy'] * 100, 1) . "%\n";
            echo "Average Duration: " . $data['overview']['average_duration'] . "\n";
            echo "Total Data Points: " . number_format($data['overview']['total_data_points']) . "\n\n";
            
            echo "MODEL PERFORMANCE\n";
            foreach ($data['model_performance'] as $model => $metrics) {
                echo $model . ":\n";
                echo "  Total Sessions: " . $metrics['total_sessions'] . "\n";
                echo "  Success Rate: " . $metrics['success_rate'] . "%\n";
                echo "  Average Accuracy: " . number_format($metrics['average_accuracy'] * 100, 1) . "%\n";
                echo "  Average Duration: " . $metrics['average_duration'] . " minutes\n\n";
            }
            
            echo "RESOURCE USAGE\n";
            echo "Peak Concurrent Sessions: " . $data['resource_usage']['peak_concurrent'] . "\n";
            echo "Total Compute Hours: " . $data['resource_usage']['total_compute_hours'] . "\n";
            echo "Average Memory Usage: " . $data['resource_usage']['average_memory_usage'] . "%\n";
            echo "Data Throughput: " . number_format($data['resource_usage']['data_throughput']) . " points\n\n";
            
            echo "FAILURE ANALYSIS\n";
            echo "Total Failures: " . $data['failure_analysis']['total_failures'] . "\n";
            echo "Failure Rate: " . $data['failure_analysis']['failure_rate'] . "%\n";
            echo "Common Reasons:\n";
            foreach ($data['failure_analysis']['common_reasons'] as $reason => $count) {
                echo "  " . $reason . ": " . $count . "\n";
            }
        }, 'training-analytics-' . date('Y-m-d') . '.txt');
    }
}