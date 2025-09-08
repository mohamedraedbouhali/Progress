<?php

require_once 'vendor/autoload.php';

use App\Entity\Notification;
use App\Entity\User;
use App\Entity\Opportunity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

// Bootstrap Symfony
$kernel = new \App\Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();

/** @var EntityManagerInterface $entityManager */
$entityManager = $container->get('doctrine.orm.entity_manager');

// Find the test opportunity
$opportunityRepository = $entityManager->getRepository(Opportunity::class);
$opportunity = $opportunityRepository->find(161);

if (!$opportunity) {
    echo "Opportunity not found!\n";
    exit(1);
}

// Find admin users
$userRepository = $entityManager->getRepository(User::class);
$adminUsers = $userRepository->findByRole('ROLE_ADMIN');

$declineMessage = "Not enough budget for this project - testing finance decline";

// Store decline message
$opportunity->setFinanceDeclineMessage($declineMessage);
$opportunity->setNotifiedToFinance(false);
$opportunity->setFinanceStatus('declined');

$entityManager->persist($opportunity);

// Create notifications for admin users
foreach ($adminUsers as $adminUser) {
    $notification = new Notification();
    $notification->setMessage('Finance fin@gmail.com a décliné l\'opportunité "' . $opportunity->getName() . '": ' . $declineMessage);
    $notification->setType('decline');
    $notification->setRecipient($adminUser);
    $notification->setOpportunity($opportunity);
    $notification->setIsRead(false);
    
    $entityManager->persist($notification);
    
    echo "Created notification for admin: " . $adminUser->getEmail() . "\n";
}

$entityManager->flush();
echo "Finance decline processed successfully!\n";
echo "Opportunity finance decline message: " . $opportunity->getFinanceDeclineMessage() . "\n";
echo "Finance status: " . $opportunity->getFinanceStatus() . "\n";
