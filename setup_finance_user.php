<?php

require_once __DIR__ . '/vendor/autoload.php';

use App\Entity\User;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;

// Database configuration
$dbParams = [
    'driver'   => 'pdo_mysql',
    'user'     => 'root',
    'password' => '',
    'host'     => 'localhost',
    'dbname'   => 'app',
    'charset'  => 'utf8mb4',
];

try {
    // Create entity manager
    $config = ORMSetup::createAttributeMetadataConfiguration([__DIR__ . '/src'], true);
    $connection = DriverManager::getConnection($dbParams);
    $entityManager = new EntityManager($connection, $config);

    echo "Connected to database successfully!\n";

    // Check if finance user exists
    $userRepository = $entityManager->getRepository(User::class);
    $financeUser = $userRepository->findOneBy(['email' => 'fin@gmail.com']);

    if ($financeUser) {
        echo "Finance user found: " . $financeUser->getEmail() . "\n";
        echo "Current roles: " . json_encode($financeUser->getRoles()) . "\n";
        
        // Update password and roles
        $financeUser->setPassword(password_hash('fin', PASSWORD_BCRYPT));
        $financeUser->setRoles(['ROLE_FINANCIAL_TEAM']);
        $financeUser->setName('Finance Team');
        
        echo "Updated finance user password and roles\n";
    } else {
        echo "Finance user not found. Creating new finance user...\n";
        
        // Create new finance user
        $financeUser = new User();
        $financeUser->setEmail('fin@gmail.com');
        $financeUser->setPassword(password_hash('fin', PASSWORD_BCRYPT));
        $financeUser->setRoles(['ROLE_FINANCIAL_TEAM']);
        $financeUser->setName('Finance Team');
        
        $entityManager->persist($financeUser);
        echo "Created new finance user\n";
    }

    $entityManager->flush();
    echo "Finance user setup completed successfully!\n";
    echo "Email: fin@gmail.com\n";
    echo "Password: fin\n";
    echo "Roles: " . json_encode($financeUser->getRoles()) . "\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
