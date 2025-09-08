<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

#[AsCommand(
    name: 'app:test-email',
    description: 'Send a test email',
    hidden: false,
    aliases: ['app:send-test-email']
)]
class TestEmailCommand extends Command
{
    private MailerInterface $mailer;
    private string $emailSender;
    private string $adminEmail;
    
    public function __construct(MailerInterface $mailer, string $emailSender = 'no-reply@example.com', string $adminEmail = 'admin@example.com')
    {
        parent::__construct();
        $this->mailer = $mailer;
        $this->emailSender = $emailSender;
        $this->adminEmail = $adminEmail;
    }


    protected function configure(): void
    {
        $this->setHelp('This command sends a test email to the admin email address');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        try {
            $io->note('Tentative d\'envoi d\'email à ' . $this->adminEmail);
            $io->note('Expéditeur : ' . $this->emailSender);
            
            $email = (new Email())
                ->from($this->emailSender)
                ->to($this->adminEmail)
                ->subject('Test Email from Symfony')
                ->text('This is a test email from Symfony.');

            // Configuration directe du transport SMTP
            $dsn = 'smtp://api:2421b248c84e721a957f034615998764@live.smtp.mailtrap.io:587';
            $transport = Transport::fromDsn($dsn);
            
            // Création d'une instance de Mailer avec le transport configuré
            $mailer = new \Symfony\Component\Mailer\Mailer($transport);
            $mailer->send($email);
            
            $io->success('Email de test envoyé avec succès à ' . $this->adminEmail);
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $io->error('Failed to send test email: ' . $e->getMessage());
            $io->error($e->getTraceAsString());
            return Command::FAILURE;
        }
    }
}
