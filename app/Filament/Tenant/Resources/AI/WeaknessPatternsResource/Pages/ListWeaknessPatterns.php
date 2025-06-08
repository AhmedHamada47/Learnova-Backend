<?php

namespace App\Filament\Tenant\Resources\AI\WeaknessPatternsResource\Pages;

use App\Filament\Tenant\Resources\AI\WeaknessPatternsResource;
use App\Services\AI\AIWeaknessService;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use Filament\Resources\Pages\Page;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListWeaknessPatterns extends Page
{
    protected static string $resource = WeaknessPatternsResource::class;
    
    protected static string $view = 'filament.tenant.list-weakness-patterns';
    
    public Collection $weaknessPatterns;
    public Collection $filteredPatterns;
    public ?int $severityFilter = null;
    public ?int $courseFilter = null;
    public int $currentLimit = 50;
    public Collection $courses;
    public array $courseIdeasMap = [];
    
    public function mount(): void
    {
        // Initialize collections to avoid null reference errors
        $this->weaknessPatterns = collect([]);
        $this->filteredPatterns = collect([]);
        $this->courses = collect([]);
        $this->courseIdeasMap = [];
        
        $this->loadCourseData();
        $this->loadWeaknessPatterns();
        $this->applyFilters();
    }

    /**
     * Load course data and course ideas mapping
     */
    protected function loadCourseData(): void
    {
        try {
            // Load courses with their ideas
            $this->courses = Course::with('ideas')->get();
            
            // Create a mapping of course idea IDs to names for quick lookup
            $this->courseIdeasMap = CourseIdea::pluck('name', 'id')->toArray();
        } catch (\Exception $e) {
            // Fallback to empty collections on error
            $this->courses = collect([]);
            $this->courseIdeasMap = [];
        }
    }

    /**
     * Get course options for the filter
     */
    public function getCourseOptions(): array
    {
        if (!$this->courses) {
            return [];
        }
        
        return $this->courses->pluck('name', 'id')->toArray();
    }

    /**
     * Convert course idea IDs to names
     */
    public function getCourseIdeaNames(array $ideaIdentifiers): array
    {
        $names = [];
        
        foreach ($ideaIdentifiers as $identifier) {
            // Handle both ID numbers and text names
            if (is_numeric($identifier) && isset($this->courseIdeasMap[$identifier])) {
                $names[] = $this->courseIdeasMap[$identifier];
            } elseif (is_string($identifier)) {
                // Check if it's already a name or try to find by name
                $courseIdea = CourseIdea::where('name', 'like', '%' . $identifier . '%')->first();
                $names[] = $courseIdea ? $courseIdea->name : $identifier;
            } else {
                $names[] = (string) $identifier;
            }
        }
        
        return array_unique($names);
    }
    
    public function getTitle(): string|Htmlable
    {
        return __('ai-weakness.labels.weakness_patterns');
    }
    
    /**
     * Load weakness patterns from AI service
     */
    protected function loadWeaknessPatterns(): void
    {
        try {
            $weaknessService = app(AIWeaknessService::class);
            
            // Get all patterns without severity filter (null) to see everything
            $patterns = $weaknessService->getPatterns(tenant()->id, null, $this->currentLimit);
            
            // If no real patterns, use demo data with various severity levels
            if (empty($patterns)) {
                $patterns = [
                    [
                        'pattern_id' => 'wp-demo-001',
                        'cluster' => 1,
                        'student_count' => 15,
                        'severity' => 9,
                        'description' => 'Critical issues with calculus derivatives and integration concepts - immediate attention required',
                        'weak_course_ideas' => ['Derivatives', 'Integration', 'Limits'],
                        'recommendations' => ['Extra practice sessions', 'One-on-one tutoring', 'Review fundamental concepts'],
                        'flagged' => true,
                        'created_at' => now()->subHours(2)->toISOString()
                    ],
                    [
                        'pattern_id' => 'wp-demo-002',
                        'cluster' => 2,
                        'student_count' => 8,
                        'severity' => 4,
                        'description' => 'Moderate difficulty with basic algebra and equation solving',
                        'weak_course_ideas' => ['Linear Equations', 'Quadratic Equations'],
                        'recommendations' => ['Additional practice worksheets', 'Group study sessions'],
                        'flagged' => false,
                        'created_at' => now()->subHours(5)->toISOString()
                    ],
                    [
                        'pattern_id' => 'wp-demo-003',
                        'cluster' => 3,
                        'student_count' => 12,
                        'severity' => 7,
                        'description' => 'Significant struggles with geometry theorems and proofs',
                        'weak_course_ideas' => ['Geometry Theorems', 'Mathematical Proofs'],
                        'recommendations' => ['Visual learning aids', 'Step-by-step proof tutorials'],
                        'flagged' => true,
                        'created_at' => now()->subHours(8)->toISOString()
                    ],
                    [
                        'pattern_id' => 'wp-demo-004',
                        'cluster' => 4,
                        'student_count' => 6,
                        'severity' => 2,
                        'description' => 'Minor issues with basic arithmetic operations',
                        'weak_course_ideas' => ['Addition', 'Subtraction', 'Multiplication'],
                        'recommendations' => ['Regular practice exercises'],
                        'flagged' => false,
                        'created_at' => now()->subDay()->toISOString()
                    ],
                    [
                        'pattern_id' => 'wp-demo-005',
                        'cluster' => 5,
                        'student_count' => 20,
                        'severity' => 8,
                        'description' => 'Severe difficulties with statistics and probability concepts',
                        'weak_course_ideas' => ['Statistics', 'Probability', 'Data Analysis'],
                        'recommendations' => ['Interactive simulations', 'Real-world examples', 'Remedial courses'],
                        'flagged' => true,
                        'created_at' => now()->subHours(12)->toISOString()
                    ]
                ];
            }
            
            $this->weaknessPatterns = collect($patterns);
            
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('ai-weakness.notifications.service_unavailable'))
                ->body('Using demo data: ' . $e->getMessage())
                ->warning()
                ->send();
            
            // Fallback to demo data with guaranteed structure
            $patterns = [
                [
                    'pattern_id' => 'wp-demo-fallback',
                    'cluster' => 1,
                    'student_count' => 5,
                    'severity' => 3,
                    'description' => 'Demo pattern for testing - service unavailable',
                    'weak_course_ideas' => ['Demo Topic'],
                    'recommendations' => ['Demo recommendation'],
                    'flagged' => false,
                    'created_at' => now()->subHours(1)->toISOString()
                ]
            ];
        }
        
        // Ensure all patterns have required fields
        $patterns = collect($patterns)->map(function ($pattern) {
            return array_merge([
                'pattern_id' => 'unknown',
                'cluster' => 1,
                'student_count' => 0,
                'severity' => 1,
                'description' => 'No description available',
                'weak_course_ideas' => [],
                'recommendations' => [],
                'flagged' => false,
                'created_at' => now()->toISOString()
            ], $pattern);
        })->toArray();
        
        $this->weaknessPatterns = collect($patterns);
    }

    /**
     * Apply current filters to the patterns
     */
    public function applyFilters(): void
    {
        $filtered = $this->weaknessPatterns;
        
        // Apply severity filter
        if ($this->severityFilter !== null) {
            $filtered = $filtered->filter(function ($pattern) {
                return $pattern['severity'] >= $this->severityFilter;
            });
        }
        
        // Apply course filter
        if ($this->courseFilter !== null && $this->courses) {
            $selectedCourse = $this->courses->find($this->courseFilter);
            if ($selectedCourse && $selectedCourse->ideas) {
                $courseIdeaNames = $selectedCourse->ideas->pluck('name')->toArray();
                
                $filtered = $filtered->filter(function ($pattern) use ($courseIdeaNames) {
                    if (empty($pattern['weak_course_ideas']) || !is_array($pattern['weak_course_ideas'])) {
                        return false;
                    }
                    
                    // Check if any of the pattern's weak course ideas match the selected course's ideas
                    $patternIdeaNames = $this->getCourseIdeaNames($pattern['weak_course_ideas']);
                    return !empty(array_intersect($patternIdeaNames, $courseIdeaNames));
                });
            }
        }
        
        $this->filteredPatterns = $filtered;
    }

    /**
     * Update severity filter
     */
    public function updateSeverityFilter(?int $severity): void
    {
        $this->severityFilter = $severity;
        $this->applyFilters();
    }

    /**
     * Update course filter
     */
    public function updateCourseFilter(?int $courseId): void
    {
        $this->courseFilter = $courseId;
        $this->applyFilters();
    }

    /**
     * Clear all filters
     */
    public function clearFilters(): void
    {
        $this->severityFilter = null;
        $this->courseFilter = null;
        $this->applyFilters();
    }

    /**
     * Get severity badge info
     */
    public function getSeverityBadge(int $severity): array
    {
        if ($severity >= 8) {
            return [
                'color' => 'danger',
                'icon' => 'heroicon-s-exclamation-triangle',
                'label' => __('ai-weakness.severity.critical'),
                'pulse' => true
            ];
        } elseif ($severity >= 6) {
            return [
                'color' => 'warning',
                'icon' => 'heroicon-s-exclamation-circle',
                'label' => __('ai-weakness.severity.high'),
                'pulse' => false
            ];
        } elseif ($severity >= 4) {
            return [
                'color' => 'info',
                'icon' => 'heroicon-s-information-circle',
                'label' => __('ai-weakness.severity.moderate'),
                'pulse' => false
            ];
        } else {
            return [
                'color' => 'success',
                'icon' => 'heroicon-s-check-circle',
                'label' => __('ai-weakness.severity.low'),
                'pulse' => false
            ];
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('identify_patterns')
                ->label(__('ai-weakness.actions.identify_new_patterns'))
                ->icon('heroicon-m-magnifying-glass')
                ->color('primary')
                ->form([
                    Select::make('course_id')
                        ->label(__('ai-weakness.form.course'))
                        ->options($this->getCourseOptions())
                        ->placeholder(__('ai-weakness.form.all_courses'))
                        ->searchable(),
                    
                    TextInput::make('min_students')
                        ->label(__('ai-weakness.form.min_students'))
                        ->numeric()
                        ->default(5)
                        ->minValue(2)
                        ->maxValue(50)
                        ->required()
                        ->helperText(__('ai-weakness.form.min_students_help')),
                ])
                ->action(function (array $data) {
                    $this->identifyNewPatterns($data);
                })
                ->modalWidth('md'),

            Action::make('refresh_data')
                ->label(__('ai-weakness.actions.refresh'))
                ->icon('heroicon-m-arrow-path')
                ->color('gray')
                ->action(function () {
                    $this->loadWeaknessPatterns();
                    $this->applyFilters();
                    
                    Notification::make()
                        ->title(__('ai-weakness.notifications.data_refreshed'))
                        ->success()
                        ->send();
                }),

            Action::make('view_analytics')
                ->label(__('ai-weakness.actions.view_analytics'))
                ->icon('heroicon-m-chart-bar')
                ->color('info')
                ->url(WeaknessPatternsResource::getUrl('analytics')),
        ];
    }

    /**
     * Identify new weakness patterns
     */
    protected function identifyNewPatterns(array $data): void
    {
        $weaknessService = app(AIWeaknessService::class);
        
        try {
            $result = $weaknessService->identifyPatterns(
                tenant()->id,
                $data['course_id'] ?? null,
                $data['min_students'] ?? 5
            );
            
            if ($result['status'] === 'success') {
                $patternsCount = count($result['patterns'] ?? []);
                $studentsAnalyzed = $result['total_students_analyzed'] ?? 0;
                
                Notification::make()
                    ->title(__('ai-weakness.notifications.patterns_identified_success'))
                    ->body(__('ai-weakness.notifications.patterns_identified_details', [
                        'patterns' => $patternsCount,
                        'students' => $studentsAnalyzed
                    ]))
                    ->success()
                    ->duration(8000)
                    ->send();
                    
                // Reload data
                $this->loadWeaknessPatterns();
                $this->applyFilters();
            } else {
                Notification::make()
                    ->title(__('ai-weakness.notifications.identification_failed'))
                    ->body($result['message'] ?? __('ai-weakness.notifications.no_patterns_found'))
                    ->warning()
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->title(__('ai-weakness.notifications.identification_error'))
                ->body(__('ai-weakness.notifications.service_unavailable'))
                ->danger()
                ->send();
        }
    }
}
