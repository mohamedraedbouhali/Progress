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
    
    echo "=== Authentication Debug Tool ===\n\n";
    
    // Check if the user table exists
    $tables = $connection->fetchAllAssociative("SHOW TABLES LIKE 'user'");
    if (empty($tables)) {
        echo "❌ User table doesn't exist!\n";
        exit(1);
    }
    
    // Check RH user
    $rhUser = $connection->fetchAssociative("SELECT * FROM user WHERE email = 'rh@gmail.com'");
    if (!$rhUser) {
        echo "❌ RH user not found!\n";
        exit(1);
    }
    
    echo "✅ RH User found:\n";
    echo "   ID: " . $rhUser['id'] . "\n";
    echo "   Email: " . $rhUser['email'] . "\n";
    echo "   Roles: " . $rhUser['roles'] . "\n";
    echo "   Password hash: " . substr($rhUser['password'], 0, 20) . "...\n\n";
    
    // Test password verification
    $testPassword = 'password123';
    $isValidPassword = password_verify($testPassword, $rhUser['password']);
    
    echo "Password verification test:\n";
    echo "   Test password: $testPassword\n";
    echo "   Valid: " . ($isValidPassword ? "✅ YES" : "❌ NO") . "\n\n";
    
    if (!$isValidPassword) {
        echo "Fixing password...\n";
        $newHash = password_hash($testPassword, PASSWORD_BCRYPT);
        $connection->executeStatement(
            'UPDATE user SET password = ? WHERE email = ?',
            [$newHash, 'rh@gmail.com']
        );
        echo "✅ Password updated!\n\n";
    }
    
    // Check security configuration
    echo "=== Next Steps ===\n";
    echo "1. Start your Symfony server: php -S localhost:8000 -t public\n";
    echo "2. Navigate to: http://localhost:8000/login\n";
    echo "3. Login with:\n";
    echo "   Email: rh@gmail.com\n";
    echo "   Password: password123\n";
    echo "4. After login, try accessing: http://localhost:8000/rh/dashboard\n\n";
    
    echo "If you're still getting 401 errors after login, the issue might be:\n";
    echo "- Session not being created properly\n";
    echo "- CSRF token issues\n";
    echo "- Authenticator configuration problems\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
