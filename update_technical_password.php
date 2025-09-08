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
    
    echo "=== Updating Technical User Password ===\n\n";
    
    // Find the technical user
    $techQuery = "SELECT id, email, name FROM user WHERE email = 'technical@gmail.com'";
    $techResult = $conn->executeQuery($techQuery);
    $techUser = $techResult->fetchAssociative();
    
    if (!$techUser) {
        echo "❌ Technical user not found.\n";
        exit(1);
    }
    
    // Update password to 'tech'
    $newPassword = 'tech';
    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
    
    $updateQuery = "UPDATE user SET password = ? WHERE id = ?";
    $conn->executeStatement($updateQuery, [$hashedPassword, $techUser['id']]);
    
    echo "✅ Password updated successfully!\n\n";
    echo "=== Updated Technical Team Credentials ===\n";
    echo "Email: {$techUser['email']}\n";
    echo "Password: $newPassword\n";
    echo "Role: ROLE_TECHNICAL_TEAM\n\n";
    
    echo "=== Login Instructions ===\n";
    echo "1. Go to: http://localhost:8000/login\n";
    echo "2. Use the updated credentials above\n";
    echo "3. Access: http://localhost:8000/technician/dashboard\n\n";
    
    echo "🎯 Technical user password has been changed to 'tech'!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
