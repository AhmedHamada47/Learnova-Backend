<?php

namespace App\Filament\Tenant\Resources\AI\QuizRecommendationsResource\Pages;

use App\Filament\Tenant\Resources\AI\QuizRecommendationsResource;
use Filament\Resources\Pages\Page;
use Filament\Actions\Action;
use App\Services\AI\AIQuizService;
use Illuminate\Contracts\Support\Htmlable;

class QuizRecommendationsAnalytics extends Page
{
    protected static string $resource = QuizRecommendationsResource::class;

    protected static string $view = 'filament.tenant.quiz-recommendations-analytics';

    protected static ?string $title = null;

    public function getTitle(): string|Htmlable
    {
        return __('ai-quiz.analytics.title');
    }

    public function getHeading(): string|Htmlable
    {
        return __('ai-quiz.analytics.heading');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh_data')
                ->label(__('ai-quiz.actions.refresh'))
                ->icon('heroicon-m-arrow-path')
                ->color('gray')
                ->action(function () {
                    app(AIQuizService::class)->clearRecommendationCache(tenant()->id);
                    $this->redirect(request()->header('Referer'));
                }),

            Action::make('export_analytics')
                ->label(__('ai-quiz.actions.export_analytics'))
                ->icon('heroicon-m-document-arrow-down')
                ->color('success')
                ->action(function () {
                    return $this->exportAnalyticsData();
                }),

            Action::make('back_to_list')
                ->label(__('ai-quiz.actions.back_to_list'))
                ->icon('heroicon-m-arrow-left')
                ->color('gray')
                ->url(fn (): string => QuizRecommendationsResource::getUrl('index')),
        ];
    }

    /**
     * Get analytics data for the view
     */
    public function getAnalyticsData(): array
    {
        $quizService = app(AIQuizService::class);
        
        // Get quiz statistics
        $stats = $quizService->getQuizStatistics(tenant()->id);
        
        // Get recommendation history for analysis
        $recommendations = $quizService->getRecommendationHistory(tenant()->id, 500);
        
        // Process data for analytics
        $analyticsData = [
            'overview' => [
                'total_recommendations' => count($recommendations),
                'completed_recommendations' => count(array_filter($recommendations, fn($r) => $r['completed_at'] ?? false)),
                'pending_recommendations' => count(array_filter($recommendations, fn($r) => !($r['completed_at'] ?? false))),
                'average_accuracy' => $this->calculateAverageAccuracy($recommendations),
                'most_active_course' => $this->getMostActiveCourse($recommendations),
                'completion_rate' => $this->calculateCompletionRate($recommendations),
            ],
            'difficulty_distribution' => $this->getDifficultyDistribution($recommendations),
            'purpose_distribution' => $this->getPurposeDistribution($recommendations),
            'accuracy_trends' => $this->getAccuracyTrends($recommendations),
            'course_performance' => $this->getCoursePerformance($recommendations),
            'student_engagement' => $this->getStudentEngagement($recommendations),
            'weekly_trends' => $this->getWeeklyTrends($recommendations),
            'top_performers' => $this->getTopPerformers($recommendations),
            'recommendations_needing_attention' => $this->getRecommendationsNeedingAttention($recommendations),
        ];
        
        return $analyticsData;
    }

    /**
     * Calculate average accuracy across all completed recommendations
     */
    private function calculateAverageAccuracy(array $recommendations): float
    {
        $completedWithAccuracy = array_filter($recommendations, fn($r) => 
            ($r['completed_at'] ?? false) && isset($r['accuracy_score'])
        );
        
        if (empty($completedWithAccuracy)) {
            return 0.0;
        }
        
        $totalAccuracy = array_sum(array_column($completedWithAccuracy, 'accuracy_score'));
        return round($totalAccuracy / count($completedWithAccuracy), 3);
    }

    /**
     * Get the most active course by recommendation count
     */
    private function getMostActiveCourse(array $recommendations): string
    {
        $courseCounts = [];
        foreach ($recommendations as $rec) {
            $courseId = $rec['course_id'] ?? 0;
            $courseCounts[$courseId] = ($courseCounts[$courseId] ?? 0) + 1;
        }
        
        if (empty($courseCounts)) {
            return __('ai-quiz.analytics.no_data');
        }
        
        $mostActiveCourseId = array_key_first(array_slice(arsort($courseCounts) ? $courseCounts : [], 0, 1, true));
        $courseOptions = QuizRecommendationsResource::getCourseOptions();
        
        return $courseOptions[$mostActiveCourseId] ?? __('ai-quiz.analytics.unknown_course');
    }

    /**
     * Calculate completion rate
     */
    private function calculateCompletionRate(array $recommendations): float
    {
        if (empty($recommendations)) {
            return 0.0;
        }
        
        $completed = count(array_filter($recommendations, fn($r) => $r['completed_at'] ?? false));
        return round(($completed / count($recommendations)) * 100, 1);
    }

    /**
     * Get difficulty level distribution
     */
    private function getDifficultyDistribution(array $recommendations): array
    {
        $distribution = [
            'easy' => 0,
            'medium' => 0,
            'hard' => 0,
            'mixed' => 0,
        ];
        
        foreach ($recommendations as $rec) {
            $difficulty = $rec['difficulty_level'] ?? 'mixed';
            if (isset($distribution[$difficulty])) {
                $distribution[$difficulty]++;
            }
        }
        
        return $distribution;
    }

    /**
     * Get purpose distribution
     */
    private function getPurposeDistribution(array $recommendations): array
    {
        $distribution = [
            'practice' => 0,
            'assessment' => 0,
            'review' => 0,
            'challenge' => 0,
        ];
        
        foreach ($recommendations as $rec) {
            $purpose = $rec['purpose'] ?? 'practice';
            if (isset($distribution[$purpose])) {
                $distribution[$purpose]++;
            }
        }
        
        return $distribution;
    }

    /**
     * Get accuracy trends over time
     */
    private function getAccuracyTrends(array $recommendations): array
    {
        $trends = [];
        $completedRecs = array_filter($recommendations, fn($r) => 
            ($r['completed_at'] ?? false) && isset($r['accuracy_score'])
        );
        
        // Sort by completion date
        usort($completedRecs, fn($a, $b) => 
            strtotime($a['completed_at']) <=> strtotime($b['completed_at'])
        );
        
        // Group by week
        foreach ($completedRecs as $rec) {
            $week = date('Y-W', strtotime($rec['completed_at']));
            if (!isset($trends[$week])) {
                $trends[$week] = ['total' => 0, 'sum' => 0];
            }
            $trends[$week]['total']++;
            $trends[$week]['sum'] += $rec['accuracy_score'];
        }
        
        // Calculate weekly averages
        $weeklyAverages = [];
        foreach ($trends as $week => $data) {
            $weeklyAverages[$week] = round($data['sum'] / $data['total'], 3);
        }
        
        return $weeklyAverages;
    }

    /**
     * Get course performance analysis
     */
    private function getCoursePerformance(array $recommendations): array
    {
        $coursePerformance = [];
        $courseOptions = QuizRecommendationsResource::getCourseOptions();
        
        foreach ($recommendations as $rec) {
            $courseId = $rec['course_id'] ?? 0;
            $courseName = $courseOptions[$courseId] ?? 'Unknown Course';
            
            if (!isset($coursePerformance[$courseName])) {
                $coursePerformance[$courseName] = [
                    'total_recommendations' => 0,
                    'completed' => 0,
                    'total_accuracy' => 0,
                    'accuracy_count' => 0,
                ];
            }
            
            $coursePerformance[$courseName]['total_recommendations']++;
            
            if ($rec['completed_at'] ?? false) {
                $coursePerformance[$courseName]['completed']++;
                
                if (isset($rec['accuracy_score'])) {
                    $coursePerformance[$courseName]['total_accuracy'] += $rec['accuracy_score'];
                    $coursePerformance[$courseName]['accuracy_count']++;
                }
            }
        }
        
        // Calculate averages
        foreach ($coursePerformance as $course => $data) {
            $coursePerformance[$course]['completion_rate'] = 
                $data['total_recommendations'] > 0 
                    ? round(($data['completed'] / $data['total_recommendations']) * 100, 1)
                    : 0;
            
            $coursePerformance[$course]['average_accuracy'] = 
                $data['accuracy_count'] > 0 
                    ? round($data['total_accuracy'] / $data['accuracy_count'], 3)
                    : 0;
        }
        
        return $coursePerformance;
    }

    /**
     * Get student engagement metrics
     */
    private function getStudentEngagement(array $recommendations): array
    {
        $engagement = [];
        $studentOptions = QuizRecommendationsResource::getStudentOptions();
        
        foreach ($recommendations as $rec) {
            $studentId = $rec['student_id'] ?? 0;
            $studentName = $studentOptions[$studentId] ?? 'Unknown Student';
            
            if (!isset($engagement[$studentName])) {
                $engagement[$studentName] = [
                    'total_recommendations' => 0,
                    'completed' => 0,
                    'total_accuracy' => 0,
                    'accuracy_count' => 0,
                ];
            }
            
            $engagement[$studentName]['total_recommendations']++;
            
            if ($rec['completed_at'] ?? false) {
                $engagement[$studentName]['completed']++;
                
                if (isset($rec['accuracy_score'])) {
                    $engagement[$studentName]['total_accuracy'] += $rec['accuracy_score'];
                    $engagement[$studentName]['accuracy_count']++;
                }
            }
        }
        
        // Calculate metrics and sort by engagement
        foreach ($engagement as $student => $data) {
            $engagement[$student]['completion_rate'] = 
                $data['total_recommendations'] > 0 
                    ? round(($data['completed'] / $data['total_recommendations']) * 100, 1)
                    : 0;
            
            $engagement[$student]['average_accuracy'] = 
                $data['accuracy_count'] > 0 
                    ? round($data['total_accuracy'] / $data['accuracy_count'], 3)
                    : 0;
        }
        
        // Sort by total recommendations (most engaged first)
        uasort($engagement, fn($a, $b) => $b['total_recommendations'] <=> $a['total_recommendations']);
        
        return array_slice($engagement, 0, 10, true); // Top 10 most engaged
    }

    /**
     * Get weekly trend data
     */
    private function getWeeklyTrends(array $recommendations): array
    {
        $trends = [];
        
        foreach ($recommendations as $rec) {
            $week = date('Y-W', strtotime($rec['created_at']));
            if (!isset($trends[$week])) {
                $trends[$week] = [
                    'generated' => 0,
                    'completed' => 0,
                ];
            }
            
            $trends[$week]['generated']++;
            
            if ($rec['completed_at'] ?? false) {
                $trends[$week]['completed']++;
            }
        }
        
        // Sort by week
        ksort($trends);
        
        return array_slice($trends, -8, null, true); // Last 8 weeks
    }

    /**
     * Get top performing students
     */
    private function getTopPerformers(array $recommendations): array
    {
        $performers = [];
        $studentOptions = QuizRecommendationsResource::getStudentOptions();
        
        foreach ($recommendations as $rec) {
            if (!($rec['completed_at'] ?? false) || !isset($rec['accuracy_score'])) {
                continue;
            }
            
            $studentId = $rec['student_id'] ?? 0;
            $studentName = $studentOptions[$studentId] ?? 'Unknown Student';
            
            if (!isset($performers[$studentName])) {
                $performers[$studentName] = [
                    'total_accuracy' => 0,
                    'count' => 0,
                    'completed_count' => 0,
                ];
            }
            
            $performers[$studentName]['total_accuracy'] += $rec['accuracy_score'];
            $performers[$studentName]['count']++;
            $performers[$studentName]['completed_count']++;
        }
        
        // Calculate averages and filter
        $topPerformers = [];
        foreach ($performers as $student => $data) {
            if ($data['count'] >= 3) { // At least 3 completed recommendations
                $topPerformers[$student] = [
                    'average_accuracy' => round($data['total_accuracy'] / $data['count'], 3),
                    'completed_count' => $data['completed_count'],
                ];
            }
        }
        
        // Sort by average accuracy
        uasort($topPerformers, fn($a, $b) => $b['average_accuracy'] <=> $a['average_accuracy']);
        
        return array_slice($topPerformers, 0, 5, true); // Top 5
    }

    /**
     * Get recommendations needing attention
     */
    private function getRecommendationsNeedingAttention(array $recommendations): array
    {
        $needingAttention = [];
        
        foreach ($recommendations as $rec) {
            $createdDaysAgo = (time() - strtotime($rec['created_at'])) / (24 * 60 * 60);
            
            // Flag recommendations that are old and not completed, or have very low accuracy
            if (
                (!($rec['completed_at'] ?? false) && $createdDaysAgo > 7) ||
                (($rec['accuracy_score'] ?? 1) < 0.3 && ($rec['completed_at'] ?? false))
            ) {
                $needingAttention[] = [
                    'recommendation_id' => $rec['recommendation_id'],
                    'student_name' => $rec['student_name'] ?? 'Unknown',
                    'course_name' => $rec['course_name'] ?? 'Unknown',
                    'issue' => (!($rec['completed_at'] ?? false)) ? 'Not completed' : 'Low accuracy',
                    'created_at' => $rec['created_at'],
                    'accuracy_score' => $rec['accuracy_score'] ?? null,
                ];
            }
        }
        
        return array_slice($needingAttention, 0, 20); // Limit to 20
    }

    /**
     * Export analytics data
     */
    protected function exportAnalyticsData(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $data = $this->getAnalyticsData();
        
        return response()->streamDownload(function () use ($data) {
            echo "Quiz Recommendations Analytics Report - " . date('Y-m-d H:i:s') . "\n\n";
            
            echo "OVERVIEW\n";
            echo "Total Recommendations: " . $data['overview']['total_recommendations'] . "\n";
            echo "Completed: " . $data['overview']['completed_recommendations'] . "\n";
            echo "Pending: " . $data['overview']['pending_recommendations'] . "\n";
            echo "Average Accuracy: " . number_format($data['overview']['average_accuracy'] * 100, 1) . "%\n";
            echo "Completion Rate: " . $data['overview']['completion_rate'] . "%\n";
            echo "Most Active Course: " . $data['overview']['most_active_course'] . "\n\n";
            
            echo "DIFFICULTY DISTRIBUTION\n";
            foreach ($data['difficulty_distribution'] as $difficulty => $count) {
                echo ucfirst($difficulty) . ": " . $count . "\n";
            }
            echo "\n";
            
            echo "PURPOSE DISTRIBUTION\n";
            foreach ($data['purpose_distribution'] as $purpose => $count) {
                echo ucfirst($purpose) . ": " . $count . "\n";
            }
            echo "\n";
            
            echo "COURSE PERFORMANCE\n";
            foreach ($data['course_performance'] as $course => $metrics) {
                echo $course . ":\n";
                echo "  Total Recommendations: " . $metrics['total_recommendations'] . "\n";
                echo "  Completion Rate: " . $metrics['completion_rate'] . "%\n";
                echo "  Average Accuracy: " . number_format($metrics['average_accuracy'] * 100, 1) . "%\n\n";
            }
            
            echo "TOP PERFORMERS\n";
            foreach ($data['top_performers'] as $student => $metrics) {
                echo $student . ": " . number_format($metrics['average_accuracy'] * 100, 1) . "% (" . $metrics['completed_count'] . " completed)\n";
            }
        }, 'quiz-recommendations-analytics-' . date('Y-m-d') . '.txt');
    }
}