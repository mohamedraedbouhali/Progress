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

// Find admin users
$userRepository = $entityManager->getRepository(User::class);
$adminUsers = $userRepository->findByRole('ROLE_ADMIN');

// Find the test opportunity
$opportunityRepository = $entityManager->getRepository(Opportunity::class);
$opportunity = $opportunityRepository->findOneBy(['name' => 'Test Finance Opportunity']);

if (!$opportunity) {
    echo "Opportunity not found!\n";
    exit(1);
}

// Create finance decline notifications for admin users
foreach ($adminUsers as $adminUser) {
    $notification = new Notification();
    $notification->setMessage('Finance fin@gmail.com a décliné l\'opportunité "' . $opportunity->getName() . '": Not enough budget for this project');
    $notification->setType('decline');
    $notification->setRecipient($adminUser);
    $notification->setOpportunity($opportunity);
    $notification->setIsRead(false);
    
    $entityManager->persist($notification);
    
    echo "Created notification for admin: " . $adminUser->getEmail() . "\n";
}

$entityManager->flush();
echo "Finance decline notifications created successfully!\n";
