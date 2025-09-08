<?php
require_once 'vendor/autoload.php';

use Doctrine\DBAL\DriverManager;

// Database configuration
$connectionParams = [
    'dbname' => 'app',
    'user' => 'root',
    'password' => '',
    'host' => 'localhost',
    'driver' => 'pdo_mysql',
];

try {
    $conn = DriverManager::getConnection($connectionParams);
    
    echo "=== Finance User Debug ===\n";
    
    // Check finance user
    $sql = "SELECT id, email, name, roles FROM user WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(1, 'fin@gmail.com');
    $result = $stmt->executeQuery();
    $user = $result->fetchAssociative();
    
    if ($user) {
        echo "User found:\n";
        echo "ID: " . $user['id'] . "\n";
        echo "Email: " . $user['email'] . "\n";
        echo "Name: " . $user['name'] . "\n";
        echo "Roles (raw): " . $user['roles'] . "\n";
        
        $roles = json_decode($user['roles'], true);
        echo "Roles (decoded): " . print_r($roles, true) . "\n";
        
        // Check if roles are correct
        if (is_array($roles) && in_array('ROLE_FINANCIAL_TEAM', $roles)) {
            echo "✅ User has ROLE_FINANCIAL_TEAM\n";
        } else {
            echo "❌ User missing ROLE_FINANCIAL_TEAM\n";
            
            // Fix roles
            $correctRoles = ['ROLE_FINANCIAL_TEAM'];
            $rolesJson = json_encode($correctRoles);
            
            $updateSql = "UPDATE user SET roles = ? WHERE email = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bindValue(1, $rolesJson);
            $updateStmt->bindValue(2, 'fin@gmail.com');
            $updateStmt->executeStatement();
            
            echo "✅ Roles updated to: " . $rolesJson . "\n";
        }
        
        // Also ensure password is correct
        $hashedPassword = password_hash('fin', PASSWORD_BCRYPT);
        $updatePasswordSql = "UPDATE user SET password = ? WHERE email = ?";
        $updatePasswordStmt = $conn->prepare($updatePasswordSql);
        $updatePasswordStmt->bindValue(1, $hashedPassword);
        $updatePasswordStmt->bindValue(2, 'fin@gmail.com');
        $updatePasswordStmt->executeStatement();
        
        echo "✅ Password updated\n";
        
    } else {
        echo "❌ User not found, creating...\n";
        
        $hashedPassword = password_hash('fin', PASSWORD_BCRYPT);
        $roles = json_encode(['ROLE_FINANCIAL_TEAM']);
        
        $insertSql = "INSERT INTO user (email, password, name, roles) VALUES (?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bindValue(1, 'fin@gmail.com');
        $insertStmt->bindValue(2, $hashedPassword);
        $insertStmt->bindValue(3, 'Finance Team');
        $insertStmt->bindValue(4, $roles);
        $insertStmt->executeStatement();
        
        echo "✅ Finance user created\n";
    }
    
    echo "\n=== Final Check ===\n";
    $finalResult = $stmt->executeQuery();
    $finalUser = $finalResult->fetchAssociative();
    
    if ($finalUser) {
        echo "Final user data:\n";
        echo "Email: " . $finalUser['email'] . "\n";
        echo "Name: " . $finalUser['name'] . "\n";
        echo "Roles: " . $finalUser['roles'] . "\n";
        
        $finalRoles = json_decode($finalUser['roles'], true);
        if (is_array($finalRoles) && in_array('ROLE_FINANCIAL_TEAM', $finalRoles)) {
            echo "✅ SUCCESS: User has correct role\n";
        } else {
            echo "❌ FAILED: Role still incorrect\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
?>
