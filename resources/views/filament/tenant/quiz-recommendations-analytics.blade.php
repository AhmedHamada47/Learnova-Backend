<x-filament-panels::page>
    @php
        $analyticsData = $this->getAnalyticsData();
    @endphp

    <div class="space-y-6">
        <!-- Overview Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <x-heroicon-s-academic-cap class="h-8 w-8 text-blue-500" />
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            Total Recommendations
                        </h3>
                        <p class="text-2xl font-bold text-blue-600" id="total-recommendations">{{ $analyticsData['overview']['total_recommendations'] ?? 0 }}</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <x-heroicon-s-check-circle class="h-8 w-8 text-green-500" />
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            Completion Rate
                        </h3>
                        <p class="text-2xl font-bold text-green-600" id="completion-rate">{{ $analyticsData['overview']['completion_rate'] ?? 0 }}%</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <x-heroicon-s-chart-bar class="h-8 w-8 text-orange-500" />
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            Average Accuracy
                        </h3>
                        <p class="text-2xl font-bold text-orange-600" id="average-accuracy">{{ number_format(($analyticsData['overview']['average_accuracy'] ?? 0) * 100, 1) }}%</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <x-heroicon-s-clock class="h-8 w-8 text-red-500" />
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            Pending
                        </h3>
                        <p class="text-2xl font-bold text-red-600" id="pending-recommendations">{{ $analyticsData['overview']['pending_recommendations'] ?? 0 }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Difficulty Distribution Chart -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                    Difficulty Distribution
                </h3>
                <div class="h-64">
                    <canvas id="difficultyChart"></canvas>
                </div>
            </div>

            <!-- Purpose Distribution Chart -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                    Purpose Distribution
                </h3>
                <div class="h-64">
                    <canvas id="purposeChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Weekly Trends Chart -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                Weekly Trends
            </h3>
            <div class="h-80">
                <canvas id="weeklyTrendsChart"></canvas>
            </div>
        </div>

        <!-- Course Performance -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                Course Performance
            </h3>
            <div class="h-80">
                <canvas id="coursePerformanceChart"></canvas>
            </div>
        </div>

        <!-- Top Performers Table -->
        @if(!empty($analyticsData['top_performers']))
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                    Top Performers
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Student
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Average Accuracy
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Completed Recommendations
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($analyticsData['top_performers'] as $student => $metrics)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                    {{ $student }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $metrics['average_accuracy'] >= 0.8 ? 'bg-green-100 text-green-800' : ($metrics['average_accuracy'] >= 0.6 ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                    {{ number_format($metrics['average_accuracy'] * 100, 1) }}%
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                {{ $metrics['completed_count'] }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Recommendations Needing Attention -->
        @if(!empty($analyticsData['recommendations_needing_attention']))
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                    Recommendations Needing Attention
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Student
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Course
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Issue
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                Created
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach(array_slice($analyticsData['recommendations_needing_attention'], 0, 10) as $rec)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                    {{ $rec['student_name'] }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                {{ $rec['course_name'] }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $rec['issue'] === 'Low accuracy' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800' }}">
                                    {{ $rec['issue'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ \Carbon\Carbon::parse($rec['created_at'])->diffForHumans() }}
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
            // Chart.js configuration for dark mode
            Chart.defaults.color = document.documentElement.classList.contains('dark') ? '#e5e7eb' : '#374151';
            Chart.defaults.borderColor = document.documentElement.classList.contains('dark') ? '#374151' : '#e5e7eb';

            // Prepare data
            const analyticsData = @json($analyticsData);

            // Difficulty Distribution Chart
            const difficultyCtx = document.getElementById('difficultyChart').getContext('2d');
            new Chart(difficultyCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Easy', 'Medium', 'Hard', 'Mixed'],
                    datasets: [{
                        data: [
                            analyticsData.difficulty_distribution.easy || 0,
                            analyticsData.difficulty_distribution.medium || 0,
                            analyticsData.difficulty_distribution.hard || 0,
                            analyticsData.difficulty_distribution.mixed || 0
                        ],
                        backgroundColor: [
                            '#22c55e', // green for easy
                            '#eab308', // yellow for medium
                            '#ef4444', // red for hard
                            '#3b82f6'  // blue for mixed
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

            // Purpose Distribution Chart
            const purposeCtx = document.getElementById('purposeChart').getContext('2d');
            new Chart(purposeCtx, {
                type: 'pie',
                data: {
                    labels: ['Practice', 'Assessment', 'Review', 'Challenge'],
                    datasets: [{
                        data: [
                            analyticsData.purpose_distribution.practice || 0,
                            analyticsData.purpose_distribution.assessment || 0,
                            analyticsData.purpose_distribution.review || 0,
                            analyticsData.purpose_distribution.challenge || 0
                        ],
                        backgroundColor: [
                            '#3b82f6', // blue for practice
                            '#f59e0b', // amber for assessment
                            '#10b981', // emerald for review
                            '#8b5cf6'  // violet for challenge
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

            // Weekly Trends Chart
            const weeklyTrendsCtx = document.getElementById('weeklyTrendsChart').getContext('2d');
            const weeklyData = analyticsData.weekly_trends || {};
            const weeks = Object.keys(weeklyData);
            const generatedData = weeks.map(week => weeklyData[week].generated || 0);
            const completedData = weeks.map(week => weeklyData[week].completed || 0);

            new Chart(weeklyTrendsCtx, {
                type: 'line',
                data: {
                    labels: weeks.map(week => 'Week ' + week.split('-')[1]),
                    datasets: [{
                        label: 'Generated',
                        data: generatedData,
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        fill: true,
                        tension: 0.4
                    }, {
                        label: 'Completed',
                        data: completedData,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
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

            // Course Performance Chart
            const coursePerformanceCtx = document.getElementById('coursePerformanceChart').getContext('2d');
            const courseData = analyticsData.course_performance || {};
            const courses = Object.keys(courseData);
            const completionRates = courses.map(course => courseData[course].completion_rate || 0);
            const accuracyRates = courses.map(course => (courseData[course].average_accuracy || 0) * 100);

            new Chart(coursePerformanceCtx, {
                type: 'bar',
                data: {
                    labels: courses,
                    datasets: [{
                        label: 'Completion Rate (%)',
                        data: completionRates,
                        backgroundColor: '#3b82f6',
                        borderColor: '#1d4ed8',
                        borderWidth: 1,
                        yAxisID: 'y'
                    }, {
                        label: 'Average Accuracy (%)',
                        data: accuracyRates,
                        backgroundColor: '#10b981',
                        borderColor: '#059669',
                        borderWidth: 1,
                        yAxisID: 'y1'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            beginAtZero: true,
                            max: 100,
                            title: {
                                display: true,
                                text: 'Completion Rate (%)'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            beginAtZero: true,
                            max: 100,
                            title: {
                                display: true,
                                text: 'Average Accuracy (%)'
                            },
                            grid: {
                                drawOnChartArea: false,
                            },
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
