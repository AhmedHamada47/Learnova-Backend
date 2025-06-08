<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Filter Controls -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex flex-col sm:flex-row gap-4">
                    <!-- Severity Filter -->
                    <div class="min-w-0 flex-1">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            {{ __('ai-weakness.labels.severity_filter') }}
                        </label>
                        <select 
                            wire:model="severityFilter"
                            wire:change="updateSeverityFilter($event.target.value)"
                            class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        >
                            <option value="">{{ __('ai-weakness.labels.all_severities') }}</option>
                            <option value="8">{{ __('ai-weakness.severity.critical') }} (8-10)</option>
                            <option value="6">{{ __('ai-weakness.severity.high') }} (6+)</option>
                            <option value="4">{{ __('ai-weakness.severity.moderate') }} (4+)</option>
                            <option value="1">{{ __('ai-weakness.severity.low') }} (1+)</option>
                        </select>
                    </div>

                    <!-- Course Filter -->
                    <div class="min-w-0 flex-1">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            {{ __('ai-weakness.labels.course_filter') }}
                        </label>
                        <select 
                            wire:model="courseFilter"
                            wire:change="updateCourseFilter($event.target.value)"
                            class="block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        >
                            <option value="">{{ __('ai-weakness.form.all_courses') }}</option>
                            @foreach($this->getCourseOptions() as $courseId => $courseName)
                                <option value="{{ $courseId }}">{{ $courseName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Clear Filters Button -->
                <div class="flex items-end">
                    <button 
                        wire:click="clearFilters"
                        class="inline-flex items-center px-3 py-2 border border-gray-300 dark:border-gray-600 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                    >
                        <x-heroicon-s-x-mark class="h-4 w-4 mr-1" />
                        {{ __('ai-weakness.actions.clear_filters') }}
                    </button>
                </div>
            </div>

            <!-- Filter Summary -->
            @if($severityFilter || $courseFilter)
                <div class="mt-4 flex items-center gap-2">
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('ai-weakness.labels.active_filters') }}:</span>
                    @if($severityFilter)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 filter-tag">
                            {{ __('ai-weakness.labels.severity') }}: {{ $severityFilter }}+
                        </span>
                    @endif
                    @if($courseFilter)
                        @php
                            $selectedCourse = $this->courses->find($courseFilter);
                            $courseName = $selectedCourse ? $selectedCourse->name : "Course {$courseFilter}";
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200 filter-tag">
                            {{ __('ai-weakness.labels.course') }}: {{ $courseName }}
                        </span>
                    @endif
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        ({{ count($filteredPatterns) }} {{ __('ai-weakness.labels.patterns_found') }})
                    </span>
                </div>
            @endif
        </div>

        @if($filteredPatterns->isEmpty())
            <div class="text-center py-12">
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-8">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-gray-100">
                        {{ __('ai-weakness.messages.no_patterns') }}
                    </h3>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        @if($severityFilter || $courseFilter)
                            {{ __('ai-weakness.messages.no_patterns_with_filters') }}
                        @else
                            {{ __('ai-weakness.messages.no_patterns_description') }}
                        @endif
                    </p>
                </div>
            </div>
        @else
            <div class="grid gap-6">
                @foreach($filteredPatterns as $pattern)
                    @php
                        $severityBadge = $this->getSeverityBadge($pattern['severity']);
                        $severityColor = match(true) {
                            $pattern['severity'] >= 8 => 'border-red-500 bg-red-50 dark:bg-red-900/20 severity-critical-card',
                            $pattern['severity'] >= 6 => 'border-orange-500 bg-orange-50 dark:bg-orange-900/20 severity-high',
                            $pattern['severity'] >= 4 => 'border-yellow-500 bg-yellow-50 dark:bg-yellow-900/20 severity-moderate',
                            default => 'border-green-500 bg-green-50 dark:bg-green-900/20 severity-low'
                        };
                        $badgeClass = match(true) {
                            $pattern['severity'] >= 8 => 'severity-badge-critical',
                            $pattern['severity'] >= 6 => 'severity-badge-high',
                            $pattern['severity'] >= 4 => 'severity-badge-moderate',
                            default => 'severity-badge-low'
                        };
                        $glowEffect = $pattern['severity'] >= 8 ? 'shadow-lg shadow-red-500/25' : '';
                    @endphp
                    
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border-l-4 {{ $severityColor }} {{ $glowEffect }} p-6 transition-all duration-200 hover:shadow-md">
                        <div class="flex items-start justify-between">
                            <div class="flex items-start space-x-4 flex-1">
                                <!-- Severity Indicator -->
                                <div class="flex-shrink-0">
                                    @if($severityBadge['pulse'])
                                        <div class="relative">
                                            <div class="absolute inset-0 rounded-full animate-ping bg-red-400 opacity-75"></div>
                                            <div class="relative">
                                                <x-dynamic-component 
                                                    :component="$severityBadge['icon']" 
                                                    class="h-8 w-8 text-red-500" 
                                                />
                                            </div>
                                        </div>
                                    @else
                                        <x-dynamic-component 
                                            :component="$severityBadge['icon']" 
                                            class="h-8 w-8 {{ 
                                                $pattern['severity'] >= 6 ? 'text-orange-500' : 
                                                ($pattern['severity'] >= 4 ? 'text-yellow-500' : 'text-green-500') 
                                            }}" 
                                        />
                                    @endif
                                </div>
                                
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center space-x-3 mb-2">
                                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $pattern['pattern_id'] }}
                                        </h3>
                                        
                                        <!-- Severity Badge with Animation -->
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $badgeClass }} {{ $pattern['severity'] >= 8 ? 'animate-pulse' : '' }}">
                                            <x-dynamic-component :component="$severityBadge['icon']" class="h-4 w-4 mr-1" />
                                            {{ $severityBadge['label'] }}: {{ $pattern['severity'] }}/10
                                        </span>
                                        
                                        @if($pattern['flagged'])
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                                <x-heroicon-s-flag class="h-3 w-3 mr-1" />
                                                {{ __('ai-weakness.labels.flagged') }}
                                            </span>
                                        @endif
                                    </div>
                                    
                                    <p class="text-gray-700 dark:text-gray-300 mb-4">
                                        {{ $pattern['description'] }}
                                    </p>
                                    
                                    <!-- Pattern Details Grid -->
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                                        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                                {{ __('ai-weakness.labels.cluster') }}
                                            </dt>
                                            <dd class="mt-1">
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ 
                                                    $pattern['cluster'] === 1 ? 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200' : 
                                                    ($pattern['cluster'] === 2 ? 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200' : 
                                                    ($pattern['cluster'] === 3 ? 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200' : 
                                                    'bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200'))
                                                }}">
                                                    {{ __('ai-weakness.labels.cluster') }} {{ $pattern['cluster'] }}
                                                </span>
                                            </dd>
                                        </div>
                                        
                                        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                                {{ __('ai-weakness.labels.students_affected') }}
                                            </dt>
                                            <dd class="mt-1 text-lg font-semibold {{ 
                                                $pattern['student_count'] >= 15 ? 'text-red-600' : 
                                                ($pattern['student_count'] >= 10 ? 'text-orange-600' : 'text-green-600') 
                                            }}">
                                                {{ $pattern['student_count'] }} {{ __('ai-weakness.labels.students') }}
                                            </dd>
                                        </div>
                                        
                                        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                                {{ __('ai-weakness.labels.identified_at') }}
                                            </dt>
                                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                                @if(isset($pattern['created_at']) && $pattern['created_at'])
                                                    {{ \Carbon\Carbon::parse($pattern['created_at'])->diffForHumans() }}
                                                @else
                                                    {{ __('ai-weakness.labels.unknown_date') }}
                                                @endif
                                            </dd>
                                        </div>
                                    </div>
                                    
                                    <!-- Weak Areas -->
                                    @if(!empty($pattern['weak_course_ideas']) && is_array($pattern['weak_course_ideas']))
                                        <div class="mb-4">
                                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">
                                                {{ __('ai-weakness.labels.affected_topics') }}:
                                            </dt>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($this->getCourseIdeaNames($pattern['weak_course_ideas']) as $topicName)
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                                        <x-heroicon-s-exclamation-triangle class="h-3 w-3 mr-1" />
                                                        {{ $topicName }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                    
                                    <!-- Recommendations -->
                                    @if(!empty($pattern['recommendations']) && is_array($pattern['recommendations']))
                                        <div>
                                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">
                                                {{ __('ai-weakness.labels.recommendations') }}:
                                            </dt>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($pattern['recommendations'] as $recommendation)
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                                        <x-heroicon-s-light-bulb class="h-3 w-3 mr-1" />
                                                        {{ $recommendation }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @push('styles')
    <style>
        @keyframes severity-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        @keyframes severity-glow {
            0%, 100% { box-shadow: 0 0 5px rgba(239, 68, 68, 0.3); }
            50% { box-shadow: 0 0 20px rgba(239, 68, 68, 0.6), 0 0 30px rgba(239, 68, 68, 0.4); }
        }
        
        .severity-critical {
            animation: severity-pulse 2s infinite;
        }
        
        .severity-critical-card {
            animation: severity-glow 3s infinite;
            border-color: #ef4444 !important;
        }
        
        .severity-high {
            transition: all 0.3s ease;
            border-color: #f97316;
        }
        
        .severity-high:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(249, 115, 22, 0.25);
        }
        
        .severity-moderate {
            border-color: #eab308;
        }
        
        .severity-low {
            border-color: #22c55e;
        }
        
        .severity-badge-critical {
            background: linear-gradient(135deg, #dc2626, #ef4444);
            color: white;
            font-weight: 600;
        }
        
        .severity-badge-high {
            background: linear-gradient(135deg, #ea580c, #f97316);
            color: white;
            font-weight: 600;
        }
        
        .severity-badge-moderate {
            background: linear-gradient(135deg, #ca8a04, #eab308);
            color: white;
            font-weight: 600;
        }
        
        .severity-badge-low {
            background: linear-gradient(135deg, #16a34a, #22c55e);
            color: white;
            font-weight: 600;
        }
        
        .filter-tag {
            transition: all 0.3s ease;
        }
        
        .filter-tag:hover {
            transform: scale(1.05);
        }
    </style>
    @endpush
</x-filament-panels::page>
