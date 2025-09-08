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
    
    echo "=== Updating Admin Password ===\n\n";
    
    // Find the admin user
    $adminQuery = "SELECT id, email, name FROM user WHERE email = 'benhassenilef20@gmail.com'";
    $adminResult = $conn->executeQuery($adminQuery);
    $adminUser = $adminResult->fetchAssociative();
    
    if (!$adminUser) {
        echo "❌ Admin user not found.\n";
        exit(1);
    }
    
    // Update password to 'ilef'
    $newPassword = 'ilef';
    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
    
    $updateQuery = "UPDATE user SET password = ? WHERE id = ?";
    $conn->executeStatement($updateQuery, [$hashedPassword, $adminUser['id']]);
    
    echo "✅ Password updated successfully!\n\n";
    echo "=== Updated Admin Credentials ===\n";
    echo "Email: {$adminUser['email']}\n";
    echo "Password: $newPassword\n";
    echo "Role: ROLE_ADMIN\n\n";
    
    echo "=== Login Instructions ===\n";
    echo "1. Go to: http://localhost:8000/login\n";
    echo "2. Use the updated credentials above\n";
    echo "3. Access: http://localhost:8000/admin/dashboard\n\n";
    
    echo "🎯 Admin password has been changed to 'ilef'!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
