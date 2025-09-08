<?php

require_once __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load(__DIR__ . '/.env');

// Get MAILER_DSN from environment
$dsn = $_ENV['MAILER_DSN'];

echo "Testing RH email notification...\n";

try {
    // Create transport and mailer
    $transport = Transport::fromDsn($dsn);
    $mailer = new Mailer($transport);
    
    // Create test email
    $email = (new Email())
        ->from('benhassenilef20@gmail.com')
        ->to('benhassenilef20@gmail.com') // Send to yourself for testing
        ->subject('📋 Test - New Approved Opportunity')
        ->html('
            <h1>✅ Test RH Email - Opportunity Approved</h1>
            <p>This is a test email to verify the RH notification system is working.</p>
            <p><strong>Opportunity:</strong> Test Opportunity for RH</p>
            <p><strong>Status:</strong> ✅ Approved</p>
            <p><strong>Decision value being checked:</strong> "approved"</p>
            <p>If you receive this email, the RH notification system is working correctly!</p>
        ');
    
    // Send email
    $mailer->send($email);
    
    echo "✅ Test RH email sent successfully!\n";
    echo "Check your inbox at benhassenilef20@gmail.com\n";
    
} catch (Exception $e) {
    echo "❌ Error sending test RH email:\n";
    echo "Error: " . $e->getMessage() . "\n";
}
