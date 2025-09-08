<?php

// Simple test script to debug the send files functionality
require_once 'vendor/autoload.php';

// Test POST data simulation
$testData = [
    'fileIds' => ['1'], // Assuming file ID 1 exists
    'teams' => ['admin'],
    'message' => 'Test message'
];

echo "Testing send files functionality...\n";
echo "Test data: " . json_encode($testData) . "\n";

// Test if we can access the route
$url = 'http://localhost:8000/rh/send-files';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($testData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/x-www-form-urlencoded'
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
?>
