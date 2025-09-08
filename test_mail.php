<?php

// Paramètres SMTP de Mailtrap
$smtpHost = 'smtp.mailtrap.io';
$smtpPort = 2525;
$smtpUsername = '3fa86c25cf4aab';
$smtpPassword = '2ba28f6436e9f9';

// Destinataire et expéditeur
$to = 'admin@example.com';
$from = 'benhassenilef20@gmail.com';
$replyTo = 'benhassenilef20@gmail.com';

// Sujet et contenu
$subject = 'Test Email - Vérification de configuration';
$message = '<html><body><h1>Test Email</h1><p>Ceci est un email de test pour vérifier la configuration SMTP.</p></body></html>';

// En-têtes
$headers = [
    'MIME-Version: 1.0',
    'Content-type: text/html; charset=utf-8',
    'From: ' . $from,
    'Reply-To: ' . $replyTo,
    'X-Mailer: PHP/' . phpversion()
];

// Configuration SMTP pour mail()
$additionalParams = sprintf("-f%s", $from);

// Tentative d'envoi avec la fonction mail() native
echo "Tentative d'envoi d'email avec mail() native...\n";
$mailResult = mail($to, $subject, $message, implode("\r\n", $headers), $additionalParams);

if ($mailResult) {
    echo "✅ Email envoyé avec succès à {$to}\n";
} else {
    echo "❌ Échec de l'envoi d'email: " . error_get_last()['message'] . "\n";
}

// Tentative d'envoi avec SMTP explicite
echo "\nTentative d'envoi d'email avec SMTP explicite...\n";

try {
    // Création d'une connexion SMTP
    $smtp = fsockopen($smtpHost, $smtpPort, $errno, $errstr, 30);
    
    if (!$smtp) {
        throw new Exception("Connexion SMTP échouée: $errstr ($errno)");
    }
    
    // Lecture de la réponse du serveur
    $response = fgets($smtp, 515);
    echo "Réponse serveur: $response";
    
    // Envoi des commandes SMTP
    fputs($smtp, "EHLO " . gethostname() . "\r\n");
    $response = fgets($smtp, 515);
    echo "EHLO réponse: $response";
    
    fputs($smtp, "AUTH LOGIN\r\n");
    $response = fgets($smtp, 515);
    echo "AUTH réponse: $response";
    
    fputs($smtp, base64_encode($smtpUsername) . "\r\n");
    $response = fgets($smtp, 515);
    echo "Username réponse: $response";
    
    fputs($smtp, base64_encode($smtpPassword) . "\r\n");
    $response = fgets($smtp, 515);
    echo "Password réponse: $response";
    
    fputs($smtp, "MAIL FROM: <{$from}>\r\n");
    $response = fgets($smtp, 515);
    echo "FROM réponse: $response";
    
    fputs($smtp, "RCPT TO: <{$to}>\r\n");
    $response = fgets($smtp, 515);
    echo "TO réponse: $response";
    
    fputs($smtp, "DATA\r\n");
    $response = fgets($smtp, 515);
    echo "DATA réponse: $response";
    
    // Envoi des en-têtes et du contenu
    $emailContent = "Subject: {$subject}\r\n";
    $emailContent .= implode("\r\n", $headers) . "\r\n\r\n";
    $emailContent .= $message . "\r\n.\r\n";
    
    fputs($smtp, $emailContent);
    $response = fgets($smtp, 515);
    echo "Contenu réponse: $response";
    
    // Fermeture de la connexion
    fputs($smtp, "QUIT\r\n");
    fclose($smtp);
    
    echo "✅ Email envoyé avec succès via SMTP à {$to}\n";
    
} catch (Exception $e) {
    echo "❌ Erreur SMTP: " . $e->getMessage() . "\n";
}