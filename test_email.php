<?php

require_once 'vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load('.env');

// Get MAILER_DSN from environment
$dsn = $_ENV['MAILER_DSN'] ?? null;

if (!$dsn) {
    echo "MAILER_DSN not found in .env file\n";
    exit(1);
}

echo "Using MAILER_DSN: " . $dsn . "\n";

try {
    // Create transport and mailer
    $transport = Transport::fromDsn($dsn);
    $mailer = new Mailer($transport);

    // Create test email
    $email = (new Email())
        ->from('benhassenilef20@gmail.com')
        ->to('RH@gmail.com')
        ->subject('Test Email - RH Notification')
        ->html('<h1>Test Email</h1><p>This is a test email to verify email functionality works.</p>');

    // Send email
    $mailer->send($email);
    echo "✅ Test email sent successfully to RH@gmail.com\n";

} catch (Exception $e) {
    echo "❌ Email error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
