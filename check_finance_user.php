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
    
    echo "=== Checking Finance User ===\n";
    
    // Check if finance user exists
    $sql = "SELECT id, email, name, roles FROM user WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(1, 'fin@gmail.com');
    $result = $stmt->executeQuery();
    $user = $result->fetchAssociative();
    
    if ($user) {
        echo "Finance user found:\n";
        echo "ID: " . $user['id'] . "\n";
        echo "Email: " . $user['email'] . "\n";
        echo "Name: " . $user['name'] . "\n";
        echo "Roles: " . $user['roles'] . "\n";
        
        // Decode roles JSON
        $roles = json_decode($user['roles'], true);
        echo "Decoded roles: " . print_r($roles, true) . "\n";
        
        // Check if ROLE_FINANCIAL_TEAM is present
        if (in_array('ROLE_FINANCIAL_TEAM', $roles)) {
            echo "✅ User has ROLE_FINANCIAL_TEAM\n";
        } else {
            echo "❌ User does NOT have ROLE_FINANCIAL_TEAM\n";
            echo "Adding ROLE_FINANCIAL_TEAM...\n";
            
            // Add the role if missing
            if (!in_array('ROLE_FINANCIAL_TEAM', $roles)) {
                $roles[] = 'ROLE_FINANCIAL_TEAM';
            }
            
            $updatedRoles = json_encode($roles);
            $updateSql = "UPDATE user SET roles = ? WHERE email = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bindValue(1, $updatedRoles);
            $updateStmt->bindValue(2, 'fin@gmail.com');
            $updateStmt->executeStatement();
            
            echo "✅ ROLE_FINANCIAL_TEAM added successfully\n";
        }
        
    } else {
        echo "❌ Finance user not found!\n";
        echo "Creating finance user...\n";
        
        // Create finance user
        $hashedPassword = password_hash('fin', PASSWORD_BCRYPT);
        $roles = json_encode(['ROLE_FINANCIAL_TEAM']);
        
        $insertSql = "INSERT INTO user (email, password, name, roles) VALUES (?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bindValue(1, 'fin@gmail.com');
        $insertStmt->bindValue(2, $hashedPassword);
        $insertStmt->bindValue(3, 'Finance Team');
        $insertStmt->bindValue(4, $roles);
        $insertStmt->executeStatement();
        
        echo "✅ Finance user created successfully\n";
    }
    
    // Final verification
    echo "\n=== Final Verification ===\n";
    $verifyResult = $stmt->executeQuery();
    $verifiedUser = $verifyResult->fetchAssociative();
    
    if ($verifiedUser) {
        echo "Final user data:\n";
        echo "Email: " . $verifiedUser['email'] . "\n";
        echo "Name: " . $verifiedUser['name'] . "\n";
        echo "Roles: " . $verifiedUser['roles'] . "\n";
        
        $finalRoles = json_decode($verifiedUser['roles'], true);
        if (in_array('ROLE_FINANCIAL_TEAM', $finalRoles)) {
            echo "✅ Verification successful - User has ROLE_FINANCIAL_TEAM\n";
        } else {
            echo "❌ Verification failed - Role still missing\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
