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
    'port' => $parsedUrl['port'] ?? 3306,
    'driver' => 'pdo_mysql',
];

try {
    $connection = DriverManager::getConnection($connectionParams);
    
    echo "=== Access Denied Fix Tool ===\n\n";
    
    // Check existing users
    echo "Current users in database:\n";
    $users = $connection->fetchAllAssociative('SELECT id, email, roles FROM user');
    
    if (empty($users)) {
        echo "No users found. Creating a default RH user...\n";
        
        // Create default RH user
        $hashedPassword = password_hash('password123', PASSWORD_BCRYPT);
        $roles = json_encode(['ROLE_RH']);
        
        $connection->executeStatement(
            'INSERT INTO user (email, password, roles, name, is_new) VALUES (?, ?, ?, ?, ?)',
            ['rh@example.com', $hashedPassword, $roles, 'RH User', false]
        );
        
        echo "✅ Created RH user:\n";
        echo "   Email: rh@example.com\n";
        echo "   Password: password123\n";
        echo "   Roles: ROLE_RH\n\n";
    } else {
        foreach ($users as $user) {
            $roles = json_decode($user['roles'], true) ?? [];
            echo sprintf("ID: %d | Email: %s | Roles: %s\n", 
                $user['id'], 
                $user['email'], 
                implode(', ', $roles)
            );
        }
        echo "\n";
        
        // Check if any user has ROLE_RH
        $hasRhUser = false;
        foreach ($users as $user) {
            $roles = json_decode($user['roles'], true) ?? [];
            if (in_array('ROLE_RH', $roles)) {
                $hasRhUser = true;
                break;
            }
        }
        
        if (!$hasRhUser) {
            echo "No user with ROLE_RH found. Adding ROLE_RH to first user...\n";
            $firstUser = $users[0];
            $currentRoles = json_decode($firstUser['roles'], true) ?? [];
            $currentRoles[] = 'ROLE_RH';
            $newRoles = json_encode(array_unique($currentRoles));
            
            $connection->executeStatement(
                'UPDATE user SET roles = ? WHERE id = ?',
                [$newRoles, $firstUser['id']]
            );
            
            echo "✅ Added ROLE_RH to user: " . $firstUser['email'] . "\n\n";
        }
    }
    
    echo "=== Solutions ===\n";
    echo "1. Navigate to: http://localhost:8000/login\n";
    echo "2. Use credentials shown above to login\n";
    echo "3. You should then be able to access /rh routes\n\n";
    
    echo "=== Alternative: Create new RH user ===\n";
    echo "Enter email for new RH user (or press Enter to skip): ";
    $handle = fopen("php://stdin", "r");
    $email = trim(fgets($handle));
    
    if (!empty($email)) {
        echo "Enter password (or press Enter for 'password123'): ";
        $password = trim(fgets($handle));
        if (empty($password)) {
            $password = 'password123';
        }
        
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $roles = json_encode(['ROLE_RH']);
        
        try {
            $connection->executeStatement(
                'INSERT INTO user (email, password, roles, name, is_new) VALUES (?, ?, ?, ?, ?)',
                [$email, $hashedPassword, $roles, 'RH User', false]
            );
            
            echo "✅ Created new RH user:\n";
            echo "   Email: $email\n";
            echo "   Password: $password\n";
            echo "   Roles: ROLE_RH\n";
        } catch (Exception $e) {
            echo "❌ Error creating user: " . $e->getMessage() . "\n";
        }
    }
    
    fclose($handle);
    
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
    echo "Please check your database configuration in .env file\n";
}
