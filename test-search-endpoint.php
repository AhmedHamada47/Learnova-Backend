<?php

// This is a simple test script to verify the search endpoint functionality

// Replace these with your actual test values
$searchTerm = 'math';  // The term you want to search for
$baseUrl = 'http://your-domain.test';  // Your application's base URL

// The endpoint we're testing
$endpoint = "/courses/searchquery/{$searchTerm}";

echo "Testing endpoint: {$baseUrl}{$endpoint}\n";
echo "Press Enter to open this URL in your default browser...\n";
readline();

// This will attempt to open the URL in the default browser
if (PHP_OS_FAMILY === 'Windows') {
    system("start {$baseUrl}{$endpoint}");
} elseif (PHP_OS_FAMILY === 'Darwin') {
    system("open {$baseUrl}{$endpoint}");
} else {
    system("xdg-open {$baseUrl}{$endpoint}");
}

echo "\nTest completed.\n";
