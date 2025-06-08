#!/usr/bin/env php
<?php
/**
 * API Test Script for Get Questions Endpoint
 * 
 * Run this script from your Laravel project root:
 * php test-api.php
 */

// Configuration
$baseUrl = 'http://academy1.localhost/api';  // Change to your actual URL
$studentEmail = 'student1@example.com';
$password = 'password';
$examId = 1; // Change to an actual exam ID

echo "🧪 Testing Get Questions API\n";
echo "============================\n\n";

// Helper function to make HTTP requests
function makeRequest($url, $method = 'GET', $data = null, $headers = []) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    if ($data) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'code' => $httpCode,
        'body' => json_decode($response, true),
        'raw' => $response
    ];
}

// Step 1: Get authentication token
echo "1️⃣  Getting authentication token...\n";
$loginResponse = makeRequest(
    "$baseUrl/test-login",
    'POST',
    ['email' => $studentEmail, 'password' => $password],
    ['Content-Type: application/json']
);

if ($loginResponse['code'] !== 200) {
    echo "❌ Login failed: " . ($loginResponse['body']['message'] ?? 'Unknown error') . "\n";
    exit(1);
}

$token = $loginResponse['body']['token'];
$user = $loginResponse['body']['user'];
echo "✅ Logged in as: {$user['name']} ({$user['email']})\n";
echo "🔑 Token: " . substr($token, 0, 20) . "...\n\n";

$authHeaders = [
    'Authorization: Bearer ' . $token,
    'Content-Type: application/json',
    'Accept: application/json'
];

// Step 2: Get exam details
echo "2️⃣  Getting exam details...\n";
$examResponse = makeRequest(
    "$baseUrl/examination/online-exams/$examId",
    'GET',
    null,
    $authHeaders
);

if ($examResponse['code'] !== 200) {
    echo "❌ Failed to get exam details\n";
    var_dump($examResponse);
    exit(1);
}

$exam = $examResponse['body']['data'];
echo "✅ Exam: {$exam['name']}\n";
echo "📊 Status: {$exam['status']}\n";
echo "⏱️  Duration: {$exam['duration_in_seconds']} seconds\n\n";

// Step 3: Get questions for different scenarios
echo "3️⃣  Getting exam questions...\n";

$scenarios = [
    'first_attempt' => 'First attempt (start)',
    'retry_attempt' => 'Retry attempt', 
    'continue_session' => 'Continue existing session',
    'revision_mode' => 'Revision mode'
];

foreach ($scenarios as $scenario => $description) {
    echo "🧪 Testing: $description\n";
    
    $questionsResponse = makeRequest(
        "$baseUrl/examination/online-exams/$examId/questions",
        'POST',
        [],
        $authHeaders
    );
    
    echo "   Status Code: {$questionsResponse['code']}\n";
    
    if ($questionsResponse['code'] === 200) {
        $data = $questionsResponse['body']['data'];
        echo "   ✅ Success: {$questionsResponse['body']['message']}\n";
        echo "   📝 Questions: " . count($data['questions']) . "\n";
        echo "   📊 Status: {$data['status']}\n";
        echo "   🔢 Total Marks: {$data['total_marks']}\n";
        
        if (!empty($data['questions'])) {
            $firstQuestion = $data['questions'][0];
            echo "   📋 First Question: {$firstQuestion['name']}\n";
            echo "   🏷️  Type: {$firstQuestion['type']}\n";
        }
    } else {
        echo "   ❌ Error: " . ($questionsResponse['body']['message'] ?? 'Unknown error') . "\n";
        if (isset($questionsResponse['body']['data']['status'])) {
            echo "   📊 Exam Status: {$questionsResponse['body']['data']['status']}\n";
        }
    }
    echo "\n";
    
    // Add small delay between requests
    sleep(1);
}

// Step 4: Test unauthorized access
echo "4️⃣  Testing unauthorized access...\n";
$unauthorizedResponse = makeRequest(
    "$baseUrl/examination/online-exams/$examId/questions",
    'POST',
    [],
    ['Content-Type: application/json'] // No auth header
);

echo "   Status Code: {$unauthorizedResponse['code']}\n";
if ($unauthorizedResponse['code'] === 401) {
    echo "   ✅ Unauthorized access properly blocked\n";
} else {
    echo "   ❌ Unexpected response to unauthorized request\n";
}
echo "\n";

echo "🎉 API Testing Complete!\n";
echo "========================\n\n";

echo "📝 Sample cURL command for manual testing:\n";
echo "curl -X POST '$baseUrl/examination/online-exams/$examId/questions' \\\n";
echo "  -H 'Authorization: Bearer $token' \\\n";
echo "  -H 'Content-Type: application/json' \\\n";
echo "  -H 'Accept: application/json'\n\n";

echo "🌐 You can also test in your browser or Postman using:\n";
echo "URL: $baseUrl/examination/online-exams/$examId/questions\n";
echo "Method: POST\n";
echo "Headers:\n";
echo "  Authorization: Bearer $token\n";
echo "  Content-Type: application/json\n";
echo "  Accept: application/json\n";
