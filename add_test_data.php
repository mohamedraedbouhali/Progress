<?php

use App\Entity\User;
use App\Entity\Opportunity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

require __DIR__.'/vendor/autoload.php';

$kernel = new \App\Kernel('dev', true);
$kernel->boot();

$container = $kernel->getContainer();
$entityManager = $container->get('doctrine.orm.entity_manager');

// Create technician user
$user = new User();
$user->setEmail('technician@example.com');
$user->setRoles(['ROLE_TECHNICAL_TEAM']);
$user->setPassword('$2y$13$LJoxCW2XkVMS7NcHqNHw5.lyC6Xmr2JcWhjygEapD7t9KCcClTk8G');
$user->setIsNew(false);
$user->setName('Test Technician');

$entityManager->persist($user);

// Create an opportunity
$opportunity = new Opportunity();
$opportunity->setName('Test Opportunity');
$opportunity->setCompany('Test Company');
$opportunity->setContact('test@example.com');
$opportunity->setValue(1000);
$opportunity->setCloseDate(new \DateTime('+1 week'));
$opportunity->setStatus('New');
$opportunity->setNotifiedToTechnician(true);
$opportunity->setCreatedBy($user);

$entityManager->persist($opportunity);
$entityManager->flush();

echo "Test data created successfully!\n";
