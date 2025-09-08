<?php

// Add finance columns to opportunity table
$host = 'localhost';
$dbname = 'app';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to database successfully!\n";
    
    // Check if columns already exist
    $stmt = $pdo->query("DESCRIBE opportunity");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $columnsToAdd = [];
    
    if (!in_array('notified_to_finance', $columns)) {
        $columnsToAdd[] = "ADD COLUMN notified_to_finance BOOLEAN NOT NULL DEFAULT FALSE";
    }
    
    if (!in_array('assigned_finance_id', $columns)) {
        $columnsToAdd[] = "ADD COLUMN assigned_finance_id INT NULL";
    }
    
    if (!in_array('finance_status', $columns)) {
        $columnsToAdd[] = "ADD COLUMN finance_status VARCHAR(50) NULL";
    }
    
    if (!empty($columnsToAdd)) {
        $sql = "ALTER TABLE opportunity " . implode(', ', $columnsToAdd);
        echo "Executing: $sql\n";
        $pdo->exec($sql);
        
        // Add foreign key constraint for assigned_finance_id
        if (in_array("ADD COLUMN assigned_finance_id INT NULL", $columnsToAdd)) {
            echo "Adding foreign key constraint...\n";
            $pdo->exec("ALTER TABLE opportunity ADD CONSTRAINT FK_opportunity_assigned_finance FOREIGN KEY (assigned_finance_id) REFERENCES user(id)");
        }
        
        echo "Finance columns added successfully!\n";
    } else {
        echo "All finance columns already exist.\n";
    }
    
    // Verify the columns were added
    echo "\nCurrent opportunity table structure:\n";
    $stmt = $pdo->query("DESCRIBE opportunity");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if (in_array($row['Field'], ['notified_to_finance', 'assigned_finance_id', 'finance_status'])) {
            echo "✓ " . $row['Field'] . " - " . $row['Type'] . "\n";
        }
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
}
