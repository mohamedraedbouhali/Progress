<?php

// Check if there are any error logs related to email sending
$logFiles = [
    'var/log/dev.log',
    'var/log/prod.log'
];

echo "🔍 Checking email sending logs...\n\n";

foreach ($logFiles as $logFile) {
    if (file_exists($logFile)) {
        echo "📄 Checking $logFile:\n";
        $content = file_get_contents($logFile);
        
        // Look for recent email-related entries
        $lines = explode("\n", $content);
        $recentLines = array_slice($lines, -50); // Last 50 lines
        
        $emailLines = array_filter($recentLines, function($line) {
            return stripos($line, 'email') !== false || 
                   stripos($line, 'send') !== false ||
                   stripos($line, 'mail') !== false ||
                   stripos($line, 'rh/send-files') !== false;
        });
        
        if (empty($emailLines)) {
            echo "No recent email-related entries found.\n";
        } else {
            foreach ($emailLines as $line) {
                echo $line . "\n";
            }
        }
        echo "\n";
    } else {
        echo "❌ Log file not found: $logFile\n";
    }
}

// Check PHP error log
$phpErrorLog = ini_get('error_log');
if ($phpErrorLog && file_exists($phpErrorLog)) {
    echo "📄 Checking PHP error log: $phpErrorLog\n";
    $content = file_get_contents($phpErrorLog);
    $lines = explode("\n", $content);
    $recentLines = array_slice($lines, -20);
    
    foreach ($recentLines as $line) {
        if (!empty(trim($line))) {
            echo $line . "\n";
        }
    }
}

echo "\n✅ Log check complete.\n";
?>
