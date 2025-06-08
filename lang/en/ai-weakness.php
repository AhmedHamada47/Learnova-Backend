<?php

return [
    'navigation' => [
        'group' => 'AI Insights',
        'label' => 'Weakness Patterns',
        'badge' => 'New',
        'weakness_patterns' => 'Weakness Patterns',
    ],

    'labels' => [
        'weakness_patterns' => 'Weakness Patterns',
        'analytics' => 'Analytics',
        'severity_filter' => 'Severity Filter',
        'course_filter' => 'Course Filter',
        'all_severities' => 'All Severities',
        'all_courses' => 'All Courses',
        'active_filters' => 'Active Filters',
        'severity' => 'Severity',
        'course' => 'Course',
        'patterns_found' => 'patterns found',
        'cluster' => 'Cluster',
        'students_affected' => 'Students Affected',
        'students' => 'students',
        'identified_at' => 'Identified At',
        'unknown_date' => 'Unknown',
        'affected_topics' => 'Affected Topics',
        'recommendations' => 'Recommendations',
        'flagged' => 'Flagged',
        'pattern_details' => 'Pattern Details',
        'overview' => 'Overview',
        'severity_distribution' => 'Severity Distribution',
        'course_distribution' => 'Course Distribution',
        'trend_analysis' => 'Trend Analysis',
        'critical_patterns' => 'Critical Patterns',
        'total_patterns' => 'Total Patterns',
        'total_students' => 'Total Students Affected',
        'average_severity' => 'Average Severity',
        'flagged_patterns' => 'Flagged Patterns',
    ],

    'severity' => [
        'critical' => 'Critical',
        'high' => 'High',
        'moderate' => 'Moderate',
        'low' => 'Low',
    ],

    'actions' => [
        'identify_new_patterns' => 'Identify New Patterns',
        'refresh' => 'Refresh Data',
        'view_analytics' => 'View Analytics',
        'clear_filters' => 'Clear Filters',
        'export_patterns' => 'Export Patterns',
        'flag_pattern' => 'Flag Pattern',
        'unflag_pattern' => 'Unflag Pattern',
        'view_details' => 'View Details',
    ],

    'form' => [
        'course' => 'Course',
        'all_courses' => 'All Courses',
        'min_students' => 'Minimum Students',
        'min_students_help' => 'Minimum number of students required to form a pattern',
        'severity_threshold' => 'Severity Threshold',
        'date_range' => 'Date Range',
    ],

    'messages' => [
        'no_patterns' => 'No Weakness Patterns Found',
        'no_patterns_description' => 'Try running pattern identification to analyze student performance data.',
        'no_patterns_with_filters' => 'No patterns match your current filters. Try adjusting your criteria.',
        'loading' => 'Loading weakness patterns...',
        'service_unavailable' => 'AI service temporarily unavailable. Showing demo data.',
    ],

    'notifications' => [
        'service_unavailable' => 'AI Service Unavailable',
        'data_refreshed' => 'Data Refreshed Successfully',
        'patterns_identified_success' => 'Patterns Identified Successfully',
        'patterns_identified_details' => 'Found :patterns patterns affecting :students students',
        'identification_failed' => 'Pattern Identification Failed',
        'identification_error' => 'Error During Pattern Identification',
        'no_patterns_found' => 'No new patterns were identified with the current criteria',
        'pattern_flagged' => 'Pattern flagged for review',
        'pattern_unflagged' => 'Pattern unflagged',
        'export_started' => 'Export started - you will be notified when complete',
    ],

    'analytics' => [
        'title' => 'Weakness Pattern Analytics',
        'description' => 'Comprehensive analysis of student weakness patterns and trends',
        'loading' => 'Loading analytics data...',
        'no_data' => 'No analytics data available',
        'chart_labels' => [
            'severity_levels' => 'Severity Levels',
            'courses' => 'Courses',
            'monthly_trends' => 'Monthly Trends',
            'student_impact' => 'Student Impact',
        ],
    ],
];
