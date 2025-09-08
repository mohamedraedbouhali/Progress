<?php

// Simple test to check if the RHFile entity can be instantiated
require_once 'vendor/autoload.php';

try {
    // Test if we can create the entity
    $rhFile = new \App\Entity\RHFile();
    echo "✅ RHFile entity created successfully\n";
    
    // Test basic setters
    $rhFile->setFilename('test.txt');
    $rhFile->setOriginalFilename('test.txt');
    $rhFile->setFileSize(1024);
    $rhFile->setMimeType('text/plain');
    
    echo "✅ Basic setters work\n";
    
    // Test DateTime
    $date = new \DateTime();
    $rhFile->setUploadedAt($date);
    echo "✅ DateTime works\n";
    
    echo "All basic tests passed!\n";
    
} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
?>
