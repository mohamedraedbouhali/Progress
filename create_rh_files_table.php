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

    // Create rh_file table
    $sql = "
    CREATE TABLE IF NOT EXISTS rh_file (
        id INT AUTO_INCREMENT PRIMARY KEY,
        filename VARCHAR(255) NOT NULL,
        original_filename VARCHAR(255) NOT NULL,
        mime_type VARCHAR(100) NOT NULL,
        file_size INT NOT NULL,
        uploaded_at DATETIME NOT NULL,
        uploaded_by_id INT NOT NULL,
        description VARCHAR(500) NULL,
        INDEX IDX_uploaded_by (uploaded_by_id),
        FOREIGN KEY (uploaded_by_id) REFERENCES user(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    $conn->executeStatement($sql);
    
    echo "✅ RH Files table created successfully!\n";
    echo "Table: rh_file\n";
    echo "Columns: id, filename, original_filename, mime_type, file_size, uploaded_at, uploaded_by_id, description\n";

} catch (Exception $e) {
    echo "❌ Error creating RH Files table: " . $e->getMessage() . "\n";
}
