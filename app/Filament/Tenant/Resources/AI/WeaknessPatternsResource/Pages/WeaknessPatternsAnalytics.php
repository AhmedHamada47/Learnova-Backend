<?php

namespace App\Filament\Tenant\Resources\AI\WeaknessPatternsResource\Pages;

use App\Filament\Tenant\Resources\AI\WeaknessPatternsResource;
use App\Services\AI\AIWeaknessService;
use App\Models\Tenant\Education\Course;
use Filament\Resources\Pages\Page;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;

class WeaknessPatternsAnalytics extends Page
{
    protected static string $resource = WeaknessPatternsResource::class;

    protected static string $view = 'filament.tenant.weakness-patterns-analytics';

    public array $statistics = [];
    public Collection $criticalPatterns;
    public Collection $allPatterns;

    public function getTitle(): string|Htmlable
    {
        return __('ai-weakness.analytics.title');
    }

    public function mount(): void
    {
        // Initialize collections to avoid null reference errors
        $this->criticalPatterns = collect([]);
        $this->allPatterns = collect([]);
        $this->statistics = [];
        
        $this->loadAnalyticsData();
    }

    protected function loadAnalyticsData(): void
    {
        try {
            $weaknessService = app(AIWeaknessService::class);
            
            // Get all patterns
            $patterns = $weaknessService->getPatterns(tenant()->id, null, 100);
            
            // If no real patterns, use demo data
            if (empty($patterns)) {
                $patterns = $this->getDemoPatterns();
            }
            
            $this->allPatterns = collect($patterns);
            $this->criticalPatterns = $this->allPatterns->filter(fn($p) => $p['severity'] >= 8);
            
            // Calculate statistics
            $this->statistics = $this->calculateStatistics($this->allPatterns);
            
        } catch (\Exception $e) {
            // Use demo data on error
            $this->allPatterns = collect($this->getDemoPatterns());
            $this->criticalPatterns = $this->allPatterns->filter(fn($p) => $p['severity'] >= 8);
            $this->statistics = $this->calculateStatistics($this->allPatterns);
            
            Notification::make()
                ->title(__('ai-weakness.notifications.service_unavailable'))
                ->body('Using demo data: ' . $e->getMessage())
                ->warning()
                ->send();
        }
    }

    protected function getDemoPatterns(): array
    {
        return [
            [
                'pattern_id' => 'wp-demo-001',
                'cluster' => 1,
                'student_count' => 15,
                'severity' => 9,
                'description' => 'Critical issues with calculus derivatives and integration concepts',
                'weak_course_ideas' => ['Derivatives', 'Integration', 'Limits'],
                'recommendations' => ['Extra practice sessions', 'One-on-one tutoring'],
                'flagged' => true,
                'created_at' => now()->subHours(2)->toISOString(),
                'course_name' => 'Mathematics'
            ],
            [
                'pattern_id' => 'wp-demo-002',
                'cluster' => 2,
                'student_count' => 8,
                'severity' => 4,
                'description' => 'Moderate difficulty with basic algebra',
                'weak_course_ideas' => ['Linear Equations', 'Quadratic Equations'],
                'recommendations' => ['Additional practice worksheets'],
                'flagged' => false,
                'created_at' => now()->subHours(5)->toISOString(),
                'course_name' => 'Mathematics'
            ],
            [
                'pattern_id' => 'wp-demo-003',
                'cluster' => 3,
                'student_count' => 12,
                'severity' => 7,
                'description' => 'Struggles with physics mechanics',
                'weak_course_ideas' => ['Force', 'Motion', 'Energy'],
                'recommendations' => ['Visual demonstrations', 'Lab experiments'],
                'flagged' => true,
                'created_at' => now()->subHours(8)->toISOString(),
                'course_name' => 'Physics'
            ],
            [
                'pattern_id' => 'wp-demo-004',
                'cluster' => 4,
                'student_count' => 6,
                'severity' => 2,
                'description' => 'Minor issues with chemistry nomenclature',
                'weak_course_ideas' => ['Chemical Names', 'Formulas'],
                'recommendations' => ['Flashcard practice'],
                'flagged' => false,
                'created_at' => now()->subDay()->toISOString(),
                'course_name' => 'Chemistry'
            ],
            [
                'pattern_id' => 'wp-demo-005',
                'cluster' => 5,
                'student_count' => 20,
                'severity' => 8,
                'description' => 'Severe difficulties with organic chemistry',
                'weak_course_ideas' => ['Organic Reactions', 'Molecular Structure'],
                'recommendations' => ['Remedial courses', 'Peer tutoring'],
                'flagged' => true,
                'created_at' => now()->subHours(12)->toISOString(),
                'course_name' => 'Chemistry'
            ]
        ];
    }

    protected function calculateStatistics(Collection $patterns): array
    {
        $totalPatterns = $patterns->count();
        $totalStudents = $patterns->sum('student_count');
        $criticalCount = $patterns->filter(fn($p) => $p['severity'] >= 8)->count();
        $avgSeverity = $totalPatterns > 0 ? $patterns->avg('severity') : 0;
        
        // Severity distribution
        $severityDistribution = [
            $patterns->filter(fn($p) => $p['severity'] >= 8)->count(), // Critical
            $patterns->filter(fn($p) => $p['severity'] >= 6 && $p['severity'] < 8)->count(), // High
            $patterns->filter(fn($p) => $p['severity'] >= 4 && $p['severity'] < 6)->count(), // Moderate
            $patterns->filter(fn($p) => $p['severity'] < 4)->count() // Low
        ];
        
        // Course distribution
        $courseGroups = $patterns->groupBy('course_name');
        $courseLabels = $courseGroups->keys()->toArray();
        $courseDistribution = $courseGroups->map(fn($group) => $group->count())->values()->toArray();
        
        // Trend data (simulated weekly growth)
        $trendData = [1, 2, 3, $totalPatterns];
        $criticalTrendData = [0, 1, 1, $criticalCount];
        
        return [
            'total_patterns' => $totalPatterns,
            'total_students_affected' => $totalStudents,
            'critical_patterns' => $criticalCount,
            'average_severity' => $avgSeverity,
            'severity_distribution' => $severityDistribution,
            'course_labels' => $courseLabels ?: ['Mathematics', 'Physics', 'Chemistry'],
            'course_distribution' => $courseDistribution ?: [3, 1, 1],
            'trend_labels' => ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
            'trend_data' => $trendData,
            'critical_trend_data' => $criticalTrendData
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back_to_list')
                ->label('← Back to Patterns')
                ->icon('heroicon-m-arrow-left')
                ->color('gray')
                ->url(WeaknessPatternsResource::getUrl('index')),

            Action::make('refresh_analytics')
                ->label(__('ai-weakness.actions.refresh'))
                ->icon('heroicon-m-arrow-path')
                ->color('primary')
                ->action(function () {
                    $this->loadAnalyticsData();
                    
                    Notification::make()
                        ->title(__('ai-weakness.notifications.data_refreshed'))
                        ->success()
                        ->send();
                }),
                
            Action::make('export_analytics')
                ->label('Export Analytics')
                ->icon('heroicon-m-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    Notification::make()
                        ->title('Export feature coming soon')
                        ->info()
                        ->send();
                }),
        ];
    }
}
