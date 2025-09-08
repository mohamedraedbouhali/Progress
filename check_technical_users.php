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
    
    echo "=== Technical Team Users Check ===\n\n";
    
    // Check for technical team users
    $techQuery = "SELECT id, email, name, roles FROM user WHERE roles LIKE '%ROLE_TECHNICAL_TEAM%'";
    $techResult = $conn->executeQuery($techQuery);
    $techUsers = $techResult->fetchAllAssociative();
    
    if (empty($techUsers)) {
        echo "❌ No technical team users found.\n";
        echo "Creating a technical team user...\n";
        
        $hashedPassword = password_hash('tech123', PASSWORD_BCRYPT);
        $roles = json_encode(['ROLE_TECHNICAL_TEAM']);
        
        $conn->executeStatement(
            'INSERT INTO user (email, password, roles, name, is_new) VALUES (?, ?, ?, ?, ?)',
            ['tech@gmail.com', $hashedPassword, $roles, 'Technical Team', false]
        );
        
        echo "✅ Created technical team user:\n";
        echo "   Email: tech@gmail.com\n";
        echo "   Password: tech123\n";
        echo "   Role: ROLE_TECHNICAL_TEAM\n\n";
    } else {
        echo "✅ Found " . count($techUsers) . " technical team user(s):\n";
        foreach ($techUsers as $user) {
            echo "   - ID: {$user['id']}, Email: {$user['email']}, Name: " . ($user['name'] ?: 'N/A') . "\n";
            echo "     Roles: {$user['roles']}\n";
        }
        echo "\n";
    }
    
    // Check all users and their roles
    echo "=== All Users and Their Roles ===\n";
    $allUsersQuery = "SELECT id, email, name, roles FROM user ORDER BY id";
    $allUsersResult = $conn->executeQuery($allUsersQuery);
    $allUsers = $allUsersResult->fetchAllAssociative();
    
    foreach ($allUsers as $user) {
        $roles = json_decode($user['roles'], true) ?? [];
        echo "ID: {$user['id']} | Email: {$user['email']} | Name: " . ($user['name'] ?: 'N/A') . " | Roles: " . implode(', ', $roles) . "\n";
    }
    
    echo "\n=== Login Instructions ===\n";
    echo "1. Go to: http://localhost:8000/login\n";
    echo "2. Use technical team credentials:\n";
    if (!empty($techUsers)) {
        echo "   Email: {$techUsers[0]['email']}\n";
        echo "   Password: (check with admin or use tech123 if just created)\n";
    } else {
        echo "   Email: tech@gmail.com\n";
        echo "   Password: tech123\n";
    }
    echo "3. After login, access: http://localhost:8000/technician/dashboard\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
