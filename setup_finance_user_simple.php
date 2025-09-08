<?php

// Simple database connection and user setup
$host = 'localhost';
$dbname = 'app';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to database successfully!\n";
    
    // Check if finance user exists
    $stmt = $pdo->prepare("SELECT * FROM user WHERE email = ?");
    $stmt->execute(['fin@gmail.com']);
    $user = $stmt->fetch();
    
    $hashedPassword = password_hash('fin', PASSWORD_BCRYPT);
    $roles = json_encode(['ROLE_FINANCIAL_TEAM']);
    
    if ($user) {
        echo "Finance user found. Updating...\n";
        
        // Update existing user
        $stmt = $pdo->prepare("UPDATE user SET password = ?, roles = ?, name = ? WHERE email = ?");
        $stmt->execute([$hashedPassword, $roles, 'Finance Team', 'fin@gmail.com']);
        
        echo "Updated finance user successfully!\n";
    } else {
        echo "Finance user not found. Creating new user...\n";
        
        // Create new user
        $stmt = $pdo->prepare("INSERT INTO user (email, password, roles, name) VALUES (?, ?, ?, ?)");
        $stmt->execute(['fin@gmail.com', $hashedPassword, $roles, 'Finance Team']);
        
        echo "Created new finance user successfully!\n";
    }
    
    // Verify the user
    $stmt = $pdo->prepare("SELECT email, roles, name FROM user WHERE email = ?");
    $stmt->execute(['fin@gmail.com']);
    $user = $stmt->fetch();
    
    echo "Finance user details:\n";
    echo "Email: " . $user['email'] . "\n";
    echo "Name: " . $user['name'] . "\n";
    echo "Roles: " . $user['roles'] . "\n";
    echo "Password: fin\n";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
