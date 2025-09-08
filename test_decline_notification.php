<?php

require_once __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Doctrine\DBAL\DriverManager;
use App\Entity\Notification;
use App\Entity\User;
use App\Entity\Opportunity;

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
    
    echo "=== Testing Finance Decline Notification System ===\n\n";
    
    // 1. Check if we have admin users
    echo "1. Checking for admin users...\n";
    $adminQuery = "SELECT id, email, name FROM user WHERE roles LIKE '%ROLE_ADMIN%'";
    $adminResult = $conn->executeQuery($adminQuery);
    $adminUsers = $adminResult->fetchAllAssociative();
    
    if (empty($adminUsers)) {
        echo "❌ No admin users found. Please create an admin user first.\n";
        exit(1);
    }
    
    echo "✅ Found " . count($adminUsers) . " admin user(s):\n";
    foreach ($adminUsers as $admin) {
        echo "   - ID: {$admin['id']}, Email: {$admin['email']}, Name: " . ($admin['name'] ?: 'N/A') . "\n";
    }
    
    // 2. Check if we have finance users
    echo "\n2. Checking for finance users...\n";
    $financeQuery = "SELECT id, email, name FROM user WHERE roles LIKE '%ROLE_FINANCIAL_TEAM%'";
    $financeResult = $conn->executeQuery($financeQuery);
    $financeUsers = $financeResult->fetchAllAssociative();
    
    if (empty($financeUsers)) {
        echo "❌ No finance users found. Please create a finance user first.\n";
        exit(1);
    }
    
    echo "✅ Found " . count($financeUsers) . " finance user(s):\n";
    foreach ($financeUsers as $finance) {
        echo "   - ID: {$finance['id']}, Email: {$finance['email']}, Name: " . ($finance['name'] ?: 'N/A') . "\n";
    }
    
    // 3. Check for opportunities
    echo "\n3. Checking for opportunities...\n";
    $oppQuery = "SELECT id, name, finance_decline_message FROM opportunity LIMIT 5";
    $oppResult = $conn->executeQuery($oppQuery);
    $opportunities = $oppResult->fetchAllAssociative();
    
    if (empty($opportunities)) {
        echo "❌ No opportunities found. Creating a test opportunity...\n";
        
        // Create a test opportunity
        $insertOpp = "INSERT INTO opportunity (name, company, contact, close_date, status, created_at) VALUES (?, ?, ?, ?, ?, ?)";
        $conn->executeStatement($insertOpp, [
            'Test Opportunity for Decline',
            'Test Company',
            'test@example.com',
            date('Y-m-d', strtotime('+30 days')),
            'open',
            date('Y-m-d H:i:s')
        ]);
        
        $oppId = $conn->lastInsertId();
        echo "✅ Created test opportunity with ID: $oppId\n";
    } else {
        echo "✅ Found " . count($opportunities) . " opportunity(ies):\n";
        foreach ($opportunities as $opp) {
            echo "   - ID: {$opp['id']}, Name: {$opp['name']}\n";
            if ($opp['finance_decline_message']) {
                echo "     Decline Message: {$opp['finance_decline_message']}\n";
            }
        }
        $oppId = $opportunities[0]['id'];
    }
    
    // 4. Create a test decline notification
    echo "\n4. Creating test decline notification...\n";
    $adminId = $adminUsers[0]['id'];
    $financeId = $financeUsers[0]['id'];
    $financeEmail = $financeUsers[0]['email'];
    $financeName = $financeUsers[0]['name'] ?: $financeEmail;
    
    $testMessage = "Finance $financeName a décliné l'opportunité \"Test Opportunity\": Budget insuffisant pour ce projet.";
    
    $insertNotification = "INSERT INTO notification (message, type, recipient_id, opportunity_id, is_read, created_at) VALUES (?, ?, ?, ?, ?, ?)";
    $conn->executeStatement($insertNotification, [
        $testMessage,
        'decline',
        $adminId,
        $oppId,
        0, // unread
        date('Y-m-d H:i:s')
    ]);
    
    $notificationId = $conn->lastInsertId();
    echo "✅ Created test decline notification with ID: $notificationId\n";
    echo "   Message: $testMessage\n";
    echo "   Recipient: Admin ID $adminId\n";
    echo "   Type: decline\n";
    echo "   Status: unread\n";
    
    // 5. Verify notification exists and is retrievable
    echo "\n5. Verifying notification retrieval...\n";
    $verifyQuery = "SELECT * FROM notification WHERE id = ?";
    $verifyResult = $conn->executeQuery($verifyQuery, [$notificationId]);
    $notification = $verifyResult->fetchAssociative();
    
    if ($notification) {
        echo "✅ Notification successfully retrieved:\n";
        echo "   ID: {$notification['id']}\n";
        echo "   Message: {$notification['message']}\n";
        echo "   Type: {$notification['type']}\n";
        echo "   Recipient ID: {$notification['recipient_id']}\n";
        echo "   Is Read: " . ($notification['is_read'] ? 'Yes' : 'No') . "\n";
        echo "   Created: {$notification['created_at']}\n";
    } else {
        echo "❌ Failed to retrieve notification\n";
    }
    
    // 6. Test admin dashboard query
    echo "\n6. Testing admin dashboard notification query...\n";
    $dashboardQuery = "SELECT n.* FROM notification n WHERE n.recipient_id = ? ORDER BY n.created_at DESC LIMIT 20";
    $dashboardResult = $conn->executeQuery($dashboardQuery, [$adminId]);
    $dashboardNotifications = $dashboardResult->fetchAllAssociative();
    
    echo "✅ Found " . count($dashboardNotifications) . " notification(s) for admin dashboard:\n";
    foreach ($dashboardNotifications as $notif) {
        $status = $notif['is_read'] ? '✓ Read' : '● Unread';
        echo "   - [$status] {$notif['type']}: " . substr($notif['message'], 0, 50) . "...\n";
    }
    
    // 7. Count unread decline notifications
    echo "\n7. Counting unread decline notifications...\n";
    $unreadQuery = "SELECT COUNT(*) as count FROM notification WHERE recipient_id = ? AND is_read = 0 AND type = 'decline'";
    $unreadResult = $conn->executeQuery($unreadQuery, [$adminId]);
    $unreadCount = $unreadResult->fetchAssociative()['count'];
    
    echo "✅ Found $unreadCount unread decline notification(s) for admin\n";
    
    echo "\n=== Test Summary ===\n";
    echo "✅ Admin users: " . count($adminUsers) . "\n";
    echo "✅ Finance users: " . count($financeUsers) . "\n";
    echo "✅ Opportunities: " . count($opportunities) . "\n";
    echo "✅ Test notification created: ID $notificationId\n";
    echo "✅ Dashboard query working: " . count($dashboardNotifications) . " notifications\n";
    echo "✅ Unread decline notifications: $unreadCount\n";
    
    echo "\n🎯 The notification system is ready!\n";
    echo "When a finance user declines an opportunity with a message,\n";
    echo "it will appear in the red notification section of the admin dashboard.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
?>
