<?php

// Test the upload route directly
$url = 'http://localhost/SymApp/App/public/rh/upload-file';

// Create a test file
$testFile = tempnam(sys_get_temp_dir(), 'test');
file_put_contents($testFile, 'Test file content');

// Prepare POST data
$postData = [
    'file' => new CURLFile($testFile, 'text/plain', 'test.txt')
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: " . $httpCode . "\n";
echo "Response: " . $response . "\n";

// Clean up
unlink($testFile);
?>
