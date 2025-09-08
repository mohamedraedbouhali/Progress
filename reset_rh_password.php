<?php

require_once __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Doctrine\DBAL\DriverManager;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

// Parse DATABASE_URL
$databaseUrl = $_ENV['DATABASE_URL'] ?? 'mysql://root:@127.0.0.1:3306/app';
$parsedUrl = parse_url($databaseUrl);

$connectionParams = [
    'dbname' => ltrim($parsedUrl['path'], '/'),
    'user' => $parsedUrl['user'] ?? 'root',
    'password' => $parsedUrl['pass'] ?? '',
    'host' => $parsedUrl['host'] ?? 'localhost',
    'port' => $parsedUrl['port'] ?? 3306,
    'driver' => 'pdo_mysql',
];

try {
    $connection = DriverManager::getConnection($connectionParams);
    
    // Reset RH user password to 'password123'
    $newPassword = password_hash('password123', PASSWORD_BCRYPT);
    
    $connection->executeStatement(
        'UPDATE user SET password = ? WHERE email = ?',
        [$newPassword, 'rh@gmail.com']
    );
    
    echo "✅ RH password reset successfully!\n";
    echo "Email: rh@gmail.com\n";
    echo "New Password: password123\n\n";
    echo "Now you can login at: http://localhost:8000/login\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
