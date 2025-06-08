<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Overview Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <x-heroicon-s-chart-bar class="h-8 w-8 text-blue-500" />
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('ai-weakness.labels.total_patterns') }}
                        </h3>
                        <p class="text-2xl font-bold text-blue-600" id="total-patterns">{{ isset($statistics['total_patterns']) ? $statistics['total_patterns'] : 0 }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <x-heroicon-s-users class="h-8 w-8 text-green-500" />
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('ai-weakness.labels.total_students') }}
                        </h3>
                        <p class="text-2xl font-bold text-green-600" id="total-students">{{ isset($statistics['total_students_affected']) ? $statistics['total_students_affected'] : 0 }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <x-heroicon-s-exclamation-triangle class="h-8 w-8 text-red-500" />
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('ai-weakness.labels.critical_patterns') }}
                        </h3>
                        <p class="text-2xl font-bold text-red-600" id="critical-patterns">{{ isset($statistics['critical_patterns']) ? $statistics['critical_patterns'] : 0 }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <x-heroicon-s-calculator class="h-8 w-8 text-orange-500" />
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('ai-weakness.labels.average_severity') }}
                        </h3>
                        <p class="text-2xl font-bold text-orange-600" id="average-severity">{{ isset($statistics['average_severity']) ? number_format($statistics['average_severity'], 1) : '0.0' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Severity Distribution Chart -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                    {{ __('ai-weakness.labels.severity_distribution') }}
                </h3>
                <div class="h-64">
                    <canvas id="severityChart"></canvas>
                </div>
            </div>

            <!-- Course Distribution Chart -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                    {{ __('ai-weakness.labels.course_distribution') }}
                </h3>
                <div class="h-64">
                    <canvas id="courseChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Trend Analysis -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                {{ __('ai-weakness.labels.trend_analysis') }}
            </h3>
            <div class="h-80">
                <canvas id="trendChart"></canvas>
            </div>
        </div>

        <!-- Critical Patterns Table -->
        @if(isset($criticalPatterns) && $criticalPatterns->isNotEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                    {{ __('ai-weakness.labels.critical_patterns') }}
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                {{ __('ai-weakness.labels.pattern_details') }}
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                {{ __('ai-weakness.labels.severity') }}
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                {{ __('ai-weakness.labels.students_affected') }}
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                {{ __('ai-weakness.labels.affected_topics') }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($criticalPatterns as $pattern)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div>
                                    <div class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                        {{ isset($pattern['pattern_id']) ? $pattern['pattern_id'] : 'Unknown Pattern' }}
                                    </div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ isset($pattern['description']) ? Str::limit($pattern['description'], 60) : 'No description available' }}
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200">
                                    {{ isset($pattern['severity']) ? $pattern['severity'] : 0 }}/10
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                {{ isset($pattern['student_count']) ? $pattern['student_count'] : 0 }} {{ __('ai-weakness.labels.students') }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1">
                                    @if(isset($pattern['weak_course_ideas']) && is_array($pattern['weak_course_ideas']) && !empty($pattern['weak_course_ideas']))
                                        @foreach(array_slice($pattern['weak_course_ideas'], 0, 3) as $topic)
                                            <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                                                {{ $topic }}
                                            </span>
                                        @endforeach
                                        @if(count($pattern['weak_course_ideas']) > 3)
                                            <span class="text-xs text-gray-500">+{{ count($pattern['weak_course_ideas']) - 3 }} more</span>
                                        @endif
                                    @else
                                        <span class="text-xs text-gray-500">No topics specified</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Chart.js configuration
            Chart.defaults.color = document.documentElement.classList.contains('dark') ? '#e5e7eb' : '#374151';
            Chart.defaults.borderColor = document.documentElement.classList.contains('dark') ? '#374151' : '#e5e7eb';

            // Prepare data with fallbacks
            const statisticsData = @json($statistics ?? []);
            const severityDistribution = statisticsData.severity_distribution || [2, 1, 1, 1];
            const courseLabels = statisticsData.course_labels || ['Mathematics', 'Physics', 'Chemistry', 'Biology'];
            const courseDistribution = statisticsData.course_distribution || [3, 1, 1, 0];
            const trendLabels = statisticsData.trend_labels || ['Week 1', 'Week 2', 'Week 3', 'Week 4'];
            const trendData = statisticsData.trend_data || [1, 2, 3, 5];
            const criticalTrendData = statisticsData.critical_trend_data || [0, 1, 1, 2];

            // Severity Distribution Chart
            const severityCtx = document.getElementById('severityChart').getContext('2d');
            new Chart(severityCtx, {
                type: 'doughnut',
                data: {
                    labels: [
                        '{{ __("ai-weakness.severity.critical") }} (8-10)',
                        '{{ __("ai-weakness.severity.high") }} (6-7)',
                        '{{ __("ai-weakness.severity.moderate") }} (4-5)',
                        '{{ __("ai-weakness.severity.low") }} (1-3)'
                    ],
                    datasets: [{
                        data: severityDistribution,
                        backgroundColor: [
                            '#ef4444', // red for critical
                            '#f97316', // orange for high
                            '#eab308', // yellow for moderate
                            '#22c55e'  // green for low
                        ],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Course Distribution Chart
            const courseCtx = document.getElementById('courseChart').getContext('2d');
            new Chart(courseCtx, {
                type: 'bar',
                data: {
                    labels: courseLabels,
                    datasets: [{
                        label: '{{ __("ai-weakness.labels.patterns_found") }}',
                        data: courseDistribution,
                        backgroundColor: '#3b82f6',
                        borderColor: '#1d4ed8',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            // Trend Analysis Chart
            const trendCtx = document.getElementById('trendChart').getContext('2d');
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: trendLabels,
                    datasets: [{
                        label: '{{ __("ai-weakness.labels.total_patterns") }}',
                        data: trendData,
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        fill: true,
                        tension: 0.4
                    }, {
                        label: '{{ __("ai-weakness.labels.critical_patterns") }}',
                        data: criticalTrendData,
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    }
                }
            });
        });
    </script>
    @endpush
</x-filament-panels::page>
