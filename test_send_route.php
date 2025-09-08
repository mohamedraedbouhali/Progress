<?php

// Test the send files route to see if it's working
echo "Testing send files route...\n";

// First, let's check if we can access the route at all
$testData = [
    'fileIds' => ['1'], // Using file ID 1 from database
    'teams' => ['admin'],
    'message' => 'Test message from PHP script'
];

echo "Test data: " . json_encode($testData) . "\n";

// Create a simple test without authentication first
$postData = http_build_query($testData);

echo "POST data: " . $postData . "\n";

// Test with curl
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost:8000/rh/send-files');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/x-www-form-urlencoded',
    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "HTTP Code: " . $httpCode . "\n";
echo "Response: " . $response . "\n";

if ($error) {
    echo "cURL Error: " . $error . "\n";
}

// Check if it's an authentication issue
if ($httpCode == 401 || $httpCode == 403) {
    echo "❌ Authentication required - this is expected for the RH route\n";
} elseif ($httpCode == 404) {
    echo "❌ Route not found\n";
} elseif ($httpCode == 405) {
    echo "❌ Method not allowed\n";
} elseif ($httpCode == 500) {
    echo "❌ Server error - check logs\n";
} else {
    echo "✅ Route accessible\n";
}
?>
