<?php

require_once 'vendor/autoload.php';

use Doctrine\DBAL\DriverManager;

try {
    // Database connection parameters
    $connectionParams = [
        'dbname' => 'app',
        'user' => 'root',
        'password' => '',
        'host' => 'localhost',
        'driver' => 'pdo_mysql',
    ];

    $conn = DriverManager::getConnection($connectionParams);

    // Check if there are any files in the rh_file table
    $files = $conn->fetchAllAssociative("SELECT * FROM rh_file ORDER BY uploaded_at DESC LIMIT 5");
    
    echo "📁 Files in database:\n";
    if (empty($files)) {
        echo "No files found in rh_file table\n";
    } else {
        foreach ($files as $file) {
            echo "ID: {$file['id']}, Name: {$file['original_filename']}, Size: {$file['file_size']}\n";
        }
    }
    
    // Check if files exist on disk
    $uploadsDir = 'public/uploads/rh_files/';
    if (is_dir($uploadsDir)) {
        $diskFiles = scandir($uploadsDir);
        $diskFiles = array_diff($diskFiles, ['.', '..']);
        echo "\n💾 Files on disk:\n";
        if (empty($diskFiles)) {
            echo "No files found in uploads directory\n";
        } else {
            foreach ($diskFiles as $file) {
                echo "File: $file\n";
            }
        }
    } else {
        echo "\n❌ Uploads directory does not exist: $uploadsDir\n";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
