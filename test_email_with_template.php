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
    
    // Création de l'email avec contenu HTML simple
    $emailContent = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Test Email avec Template</title>
</head>
<body>
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 20px; border-radius: 10px; text-align: center;">
            <h1>📄 Test Email avec Template</h1>
        </div>
        
        <div style="background: #f9f9f9; padding: 20px; border-radius: 10px; margin: 20px 0;">
            <h2>Hello Administrator,</h2>
            
            <p>Ceci est un email de test pour vérifier que le système d'envoi d'emails fonctionne correctement.</p>
            
            <div style="background: #e8f4fd; padding: 15px; border-radius: 8px; margin: 15px 0;">
                <h3>📋 Opportunity Details:</h3>
                <p><strong>Name:</strong> <span style="color: #28a745; font-weight: bold;">Test Opportunity</span></p>
                <p><strong>Company:</strong> Test Company</p>
                <p><strong>Value:</strong> 1000 DT</p>
                <p><strong>Status:</strong> <span style="color: #28a745; font-weight: 600;">✅ Approved</span></p>
            </div>
            
            <div style="background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 15px 0; border: 2px solid #28a745;">
                <h3>📄 File Information:</h3>
                <p><strong>File Name:</strong> <span style="color: #28a745; font-weight: bold;">test_document.pdf</span></p>
                <p><strong>File Size:</strong> 100 KB</p>
                <p><strong>MIME Type:</strong> application/pdf</p>
                <p><strong>Uploaded By:</strong> Test User</p>
                <p><strong>Upload Date:</strong> 2023-08-01 12:00:00</p>
                
                <div style="text-align: center; margin-top: 15px;">
                    <a href="http://localhost:8000/admin/download-pdf/1" style="display: inline-block; background-color: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-top: 15px;" target="_blank">
                        📥 Download File
                    </a>
                </div>
            </div>
            
            <p>Thank you for your attention to this matter.</p>
        </div>
        
        <div style="text-align: center; color: #666; font-size: 12px; margin-top: 20px;">
            <p>This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>
HTML;
    
    $email = (new Email())
        ->from(new Address('benhassenilef20@gmail.com', 'Test Sender'))
        ->to(new Address('benhassenilef20@gmail.com', 'Admin'))
        ->to(new Address('admin@gmail.com', 'Admin'))
        ->subject('Test Email - Template HTML')
        ->html($emailContent);
    
    // Envoi de l'email
    echo "Envoi de l'email...\n";
    $mailer->send($email);
    
    echo "✅ Email envoyé avec succès aux administrateurs\n";
    
} catch (\Exception $e) {
    echo "❌ Erreur lors de l'envoi de l'email: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}