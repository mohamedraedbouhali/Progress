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
    
    echo "=== Admin Access Fix ===\n\n";
    
    // Check for admin users
    $adminQuery = "SELECT id, email, name, roles FROM user WHERE roles LIKE '%ROLE_ADMIN%'";
    $adminResult = $conn->executeQuery($adminQuery);
    $adminUsers = $adminResult->fetchAllAssociative();
    
    if (empty($adminUsers)) {
        echo "❌ No admin users found. Creating admin user...\n";
        
        $hashedPassword = password_hash('admin123', PASSWORD_BCRYPT);
        $roles = json_encode(['ROLE_ADMIN']);
        
        $conn->executeStatement(
            'INSERT INTO user (email, password, roles, name, is_new) VALUES (?, ?, ?, ?, ?)',
            ['admin@gmail.com', $hashedPassword, $roles, 'Admin User', false]
        );
        
        echo "✅ Created admin user:\n";
        echo "   Email: admin@gmail.com\n";
        echo "   Password: admin123\n";
        echo "   Role: ROLE_ADMIN\n\n";
    } else {
        echo "✅ Found " . count($adminUsers) . " admin user(s):\n";
        foreach ($adminUsers as $admin) {
            echo "   - ID: {$admin['id']}, Email: {$admin['email']}, Name: " . ($admin['name'] ?: 'N/A') . "\n";
        }
        
        // Reset password for first admin user
        $firstAdmin = $adminUsers[0];
        $newPassword = 'admin123';
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        
        $conn->executeStatement(
            'UPDATE user SET password = ? WHERE id = ?',
            [$hashedPassword, $firstAdmin['id']]
        );
        
        echo "\n✅ Reset password for admin user: {$firstAdmin['email']}\n";
        echo "   New password: $newPassword\n\n";
    }
    
    echo "=== Admin Login Instructions ===\n";
    echo "1. Go to: http://localhost:8000/login\n";
    if (!empty($adminUsers)) {
        echo "2. Email: {$adminUsers[0]['email']}\n";
    } else {
        echo "2. Email: admin@gmail.com\n";
    }
    echo "3. Password: admin123\n";
    echo "4. Access admin dashboard: http://localhost:8000/admin/dashboard\n\n";
    
    echo "🎯 Admin access issue resolved!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
