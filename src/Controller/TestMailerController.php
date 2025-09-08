<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Annotation\Route;

class TestMailerController extends AbstractController
{
    #[Route('/test-email', name: 'test_email')]
    public function testEmail(MailerInterface $mailer): Response
    {
        try {
            $sender = $this->getParameter('app.email_sender');
            $recipient = $this->getParameter('app.admin_email');
            
            $email = (new Email())
                ->from($sender)
                ->to($recipient)
                ->subject('Test d\'envoi d\'email')
                ->text('Ceci est un email de test.');
            
            $mailer->send($email);
            
            return new Response('Email envoyé avec succès à ' . $recipient);
        } catch (\Exception $e) {
            return new Response('Erreur lors de l\'envoi de l\'email: ' . $e->getMessage(), 500);
        }
    }
}
