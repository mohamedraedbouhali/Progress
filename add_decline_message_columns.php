<?php

require_once __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Doctrine\DBAL\DriverManager;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

// Parse DATABASE_URL from .env
$databaseUrl = $_ENV['DATABASE_URL'] ?? 'mysql://root:@127.0.0.1:3306/app';
$parsedUrl = parse_url($databaseUrl);

// Database connection
$connectionParams = [
    'dbname' => ltrim($parsedUrl['path'], '/'),
    'user' => $parsedUrl['user'] ?? 'root',
    'password' => $parsedUrl['pass'] ?? '',
    'host' => $parsedUrl['host'] ?? 'localhost',
    'driver' => 'pdo_mysql',
];

try {
    $conn = DriverManager::getConnection($connectionParams);
    
    echo "=== Adding Decline Message Columns ===\n";
    
    // Check if columns already exist
    $checkColumns = "SHOW COLUMNS FROM opportunity LIKE '%decline_message%'";
    $result = $conn->executeQuery($checkColumns);
    $existingColumns = $result->fetchAllAssociative();
    
    if (count($existingColumns) > 0) {
        echo "Decline message columns already exist:\n";
        foreach ($existingColumns as $column) {
            echo "- " . $column['Field'] . "\n";
        }
    } else {
        echo "Adding decline message columns...\n";
        
        // Add technician decline message column
        $addTechColumn = "ALTER TABLE opportunity ADD COLUMN technician_decline_message TEXT NULL";
        $conn->executeStatement($addTechColumn);
        echo "✅ Added technician_decline_message column\n";
        
        // Add finance decline message column
        $addFinanceColumn = "ALTER TABLE opportunity ADD COLUMN finance_decline_message TEXT NULL";
        $conn->executeStatement($addFinanceColumn);
        echo "✅ Added finance_decline_message column\n";
    }
    
    // Verify columns were added
    echo "\n=== Verification ===\n";
    $verifyColumns = "SHOW COLUMNS FROM opportunity WHERE Field LIKE '%decline_message%'";
    $verifyResult = $conn->executeQuery($verifyColumns);
    $columns = $verifyResult->fetchAllAssociative();
    
    if (count($columns) >= 2) {
        echo "✅ SUCCESS: Decline message columns are present:\n";
        foreach ($columns as $column) {
            echo "- " . $column['Field'] . " (" . $column['Type'] . ")\n";
        }
    } else {
        echo "❌ FAILED: Some columns are missing\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
?>
