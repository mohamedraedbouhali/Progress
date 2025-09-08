<?php

require_once 'App/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;

// Configuration manuelle de Mailtrap
$host = 'smtp.mailtrap.io';
$port = 2525;
$username = '3fa86c25cf4aab';
$password = '2ba28f6436e9f9';

try {
    // Création du transport SMTP
    echo "Création du transport SMTP...\n";
    $transport = new EsmtpTransport($host, $port, false);
    $transport->setUsername($username);
    $transport->setPassword($password);
    
    // Création du mailer
    $mailer = new Mailer($transport);
    
    // Création de l'email
    $email = (new Email())
        ->from(new Address('benhassenilef20@gmail.com', 'Test Sender'))
        ->to(new Address('admin@example.com', 'Admin'))
        ->subject('Test Email - Symfony Mailer')
        ->html('<h1>Test Email</h1><p>Ceci est un email de test envoyé via Symfony Mailer.</p>');
    
    // Envoi de l'email
    echo "Envoi de l'email...\n";
    $mailer->send($email);
    
    echo "✅ Email envoyé avec succès à admin@example.com\n";
    
} catch (\Exception $e) {
    echo "❌ Erreur lors de l'envoi de l'email: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}