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

    // Drop existing table if it exists
    $conn->executeStatement("DROP TABLE IF EXISTS rh_file");
    echo "✅ Dropped existing rh_file table\n";

    // Create rh_file table with correct structure
    $sql = "
    CREATE TABLE rh_file (
        id INT AUTO_INCREMENT PRIMARY KEY,
        filename VARCHAR(255) NOT NULL,
        original_filename VARCHAR(255) NOT NULL,
        mime_type VARCHAR(100) NOT NULL,
        file_size INT NOT NULL,
        uploaded_at DATETIME NOT NULL,
        uploaded_by_id INT NOT NULL,
        description VARCHAR(500) NULL,
        INDEX IDX_BF5476CAE92F8F78 (uploaded_by_id),
        CONSTRAINT FK_BF5476CAE92F8F78 FOREIGN KEY (uploaded_by_id) REFERENCES user(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";

    $conn->executeStatement($sql);
    
    echo "✅ RH Files table created successfully!\n";
    echo "Table: rh_file\n";
    echo "Columns: id, filename, original_filename, mime_type, file_size, uploaded_at, uploaded_by_id, description\n";

} catch (Exception $e) {
    echo "❌ Error fixing RH Files table: " . $e->getMessage() . "\n";
}
