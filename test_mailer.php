<?php

require_once 'vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load('.env');

echo "🔍 Testing email configuration...\n\n";

// Get the MAILER_DSN
$mailerDsn = $_ENV['MAILER_DSN'] ?? 'Not set';
echo "📧 MAILER_DSN: " . $mailerDsn . "\n\n";

// Parse the DSN to understand the configuration
if (strpos($mailerDsn, 'mailtrap.io') !== false) {
    echo "⚠️  ISSUE FOUND: You're using Mailtrap for email testing!\n";
    echo "   Mailtrap captures emails for testing - they don't reach real recipients.\n";
    echo "   This is why emails aren't reaching benhassenilef20@gmail.com\n\n";
    
    echo "📋 Solutions:\n";
    echo "1. Check your Mailtrap inbox at https://mailtrap.io/inboxes\n";
    echo "2. Configure a real SMTP server (Gmail, Outlook, etc.)\n";
    echo "3. Use a transactional email service (SendGrid, Mailgun, etc.)\n\n";
} else {
    echo "✅ Using real SMTP configuration\n";
}

// Test sending a simple email
try {
    $transport = Transport::fromDsn($mailerDsn);
    $mailer = new Mailer($transport);
    
    $email = (new Email())
        ->from('benhassenilef20@gmail.com')
        ->to('benhassenilef20@gmail.com')
        ->subject('🧪 Test Email from RH System')
        ->text('This is a test email to verify the mailer configuration.');
    
    echo "📤 Sending test email...\n";
    $mailer->send($email);
    echo "✅ Test email sent successfully!\n";
    
    if (strpos($mailerDsn, 'mailtrap.io') !== false) {
        echo "📬 Check your Mailtrap inbox to see the email\n";
    } else {
        echo "📬 Check the recipient's inbox\n";
    }
    
} catch (Exception $e) {
    echo "❌ Failed to send test email: " . $e->getMessage() . "\n";
}

echo "\n🔧 To fix this for production:\n";
echo "1. Update MAILER_DSN in .env with a real SMTP server\n";
echo "2. For Gmail: smtp://username:password@smtp.gmail.com:587\n";
echo "3. For Outlook: smtp://username:password@smtp-mail.outlook.com:587\n";
echo "4. Remember to use app passwords for Gmail/Outlook\n";
?>
