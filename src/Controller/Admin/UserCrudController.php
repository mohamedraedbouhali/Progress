<?php

namespace App\Controller\Admin;

use App\Entity\User;
use Doctrine\DBAL\Types\DateType;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\PasswordField;
use EasyCorp\Bundle\EasyAdminBundle\Field;
use phpDocumentor\Reflection\Types\Integer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class UserCrudController extends AbstractCrudController
{
    private $passwordHasher;
    private $authorizationChecker;

    public function __construct(UserPasswordHasherInterface $passwordHasher, AuthorizationCheckerInterface $authorizationChecker)
    {
        $this->passwordHasher = $passwordHasher;
        $this->authorizationChecker = $authorizationChecker;
    }
    public static function getEntityFqcn(): string
    {
        return User::class;
    }
    public function createEntity(string $entityFqcn)
    {
        return new User();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!$entityInstance instanceof User) {
            parent::persistEntity($entityManager, $entityInstance);
            return;
        }

        // Only hash password if it's not empty and not already hashed
        $plainPassword = $entityInstance->getPassword();
        if (!empty($plainPassword) && !preg_match('/^\$2[ayb]\$.+$/', $plainPassword)) {
            $hashedPassword = $this->passwordHasher->hashPassword($entityInstance, $plainPassword);
            $entityInstance->setPassword($hashedPassword);
        }

        // Ensure user has at least ROLE_USER
        if (empty($entityInstance->getRoles())) {
            $entityInstance->setRoles(['ROLE_USER']);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!$entityInstance instanceof User) {
            parent::updateEntity($entityManager, $entityInstance);
            return;
        }

        // Get the existing user to check for password changes
        $originalData = $entityManager->getUnitOfWork()->getOriginalEntityData($entityInstance);
        if (isset($originalData['password']) && $entityInstance->getPassword() !== $originalData['password']) {
            $hashedPassword = $this->passwordHasher->hashPassword($entityInstance, $entityInstance->getPassword());
            $entityInstance->setPassword($hashedPassword);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }
    /* public function configureActions(Actions $actions): Actions
    {
        if ($this->authorizationChecker->isGranted('ROLE_ADMIN')) {
            // Allow all actions for admin
            return $actions;
        } else {
            // Disable all actions for non-admin users
            return $actions
                ->disable(Crud::PAGE_NEW, Crud::PAGE_EDIT);
        }                               
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('User')
            ->setEntityLabelInPlural('Users');
    }
 */

    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('email'),
            TextField::new('password')
                ->setFormType(PasswordType::class),
            ChoiceField::new('roles')
                ->setChoices([
                    'User' => 'ROLE_USER',
                    'Admin' => 'ROLE_ADMIN',
                    'Technical Team' => 'ROLE_TECHNICAL_TEAM',
                    'Financial Team' => 'ROLE_FINANCIAL_TEAM',
                    'RH' => 'ROLE_RH'
                ])
                ->allowMultipleChoices()
                ->setRequired(true)
                ->renderExpanded()
                ->renderExpanded()
                ->renderAsBadges(),
        ];
    }
}
