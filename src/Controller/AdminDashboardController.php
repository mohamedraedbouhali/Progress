<?php

namespace App\Controller;

use App\Entity\Opportunity;
use App\Repository\OpportunityRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Notification;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AdminDashboardController extends AbstractController
{
    #[Route('/admin/dashboard', name: 'admin_dashboard')]
    #[IsGranted('ROLE_ADMIN')]
    public function index(OpportunityRepository $opportunityRepository, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        $opportunities = $opportunityRepository->findAll();
        $newUsers = $userRepository->findBy(['isNew' => true]);
        
        // Get all notifications for current admin user (including team actions)
        $notifications = [];
        $teamNotifications = [];
        if ($user) {
            // Get all notifications including decline notifications from finance team
            $sql = 'SELECT n.* FROM notification n WHERE n.recipient_id = ? ORDER BY n.created_at DESC LIMIT 20';
            $stmt = $entityManager->getConnection()->prepare($sql);
            $result = $stmt->executeQuery([$user->getId()]);
            $notificationData = $result->fetchAllAssociative();
            
            // Get team action notifications (technician/finance approvals/declines)
            $teamSql = 'SELECT n.* FROM notification n WHERE n.recipient_id = ? AND (n.type = "decline" OR n.type = "approval" OR n.type = "info" OR n.type = "decision") ORDER BY n.created_at DESC LIMIT 15';
            $teamStmt = $entityManager->getConnection()->prepare($teamSql);
            $teamResult = $teamStmt->executeQuery([$user->getId()]);
            $teamNotificationData = $teamResult->fetchAllAssociative();
            
            // Debug: Log the query results
            error_log('All notifications query for user ' . $user->getId() . ': ' . count($notificationData) . ' results');
            error_log('Team notifications query for user ' . $user->getId() . ': ' . count($teamNotificationData) . ' results');
            foreach ($notificationData as $data) {
                error_log('Notification: ' . $data['message'] . ' - Type: ' . $data['type'] . ' - Read: ' . $data['is_read']);
            }
            
            // Convert to Notification entities
            $notificationRepository = $entityManager->getRepository(Notification::class);
            foreach ($notificationData as $data) {
                $notification = $notificationRepository->find($data['id']);
                if ($notification) {
                    // Separate unread notifications for the red notification section
                    if (!$notification->getIsRead()) {
                        $notifications[] = $notification;
                    }
                }
            }
            
            foreach ($teamNotificationData as $data) {
                $notification = $notificationRepository->find($data['id']);
                if ($notification) {
                    $teamNotifications[] = $notification;
                }
            }
        }
        
        return $this->render('admin_dashboard.html.twig', [
            'opportunities' => $opportunities,
            'new_users' => $newUsers,
            'notifications' => $notifications,
            'team_notifications' => $teamNotifications
        ]);
    }

    #[Route('/admin/add-user', name: 'admin_add_user', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function addUser(
        Request $request,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $email = $request->request->get('email');
        $password = $request->request->get('password');
        $role = $request->request->get('role');

        // Check if user already exists
        if ($userRepository->findOneBy(['email' => $email])) {
            $this->addFlash('error', 'User already exists.');
            return $this->redirectToRoute('admin_dashboard');
        }

        $user = new User();
        $user->setEmail($email);
        $user->setRoles([$role]);
        $user->setPassword($passwordHasher->hashPassword($user, $password));
        $user->setIsNew(true);
        $userRepository->save($user, true);

        $this->addFlash('success', 'User created successfully!');
        return $this->redirectToRoute('admin_dashboard');
    }

    #[Route('/admin/user/{id}/edit', name: 'admin_edit_user')]
    #[IsGranted('ROLE_ADMIN')]
    public function editUser(int $id, Request $request, UserRepository $userRepository, UserPasswordHasherInterface $passwordHasher): Response
    {
        $user = $userRepository->find($id);
        if (!$user) {
            throw $this->createNotFoundException('User not found');
        }
        if ($request->isMethod('POST')) {
            $user->setEmail($request->request->get('email'));
            $user->setRoles([$request->request->get('role')]);
            if ($request->request->get('password')) {
                $user->setPassword($passwordHasher->hashPassword($user, $request->request->get('password')));
            }
            $userRepository->save($user, true);
            $this->addFlash('success', 'User updated successfully!');
            return $this->redirectToRoute('admin_dashboard');
        }
        return $this->render('edit_user.html.twig', ['user' => $user]);
    }

    #[Route('/admin/user/{id}/delete', name: 'admin_delete_user')]
    #[IsGranted('ROLE_ADMIN')]
    public function deleteUser(int $id, UserRepository $userRepository): Response
    {
        $user = $userRepository->find($id);
        if ($user) {
            $userRepository->remove($user, true);
            $this->addFlash('success', 'User deleted successfully!');
        }
        return $this->redirectToRoute('admin_dashboard');
    }

    #[Route('/admin/user/{id}/mark-not-new', name: 'admin_mark_user_not_new')]
    #[IsGranted('ROLE_ADMIN')]
    public function markUserNotNew(int $id, UserRepository $userRepository): Response
    {
        $user = $userRepository->find($id);
        if ($user) {
            $user->setIsNew(false);
            $userRepository->save($user, true);
            $this->addFlash('success', 'User marked as seen.');
        }
        return $this->redirectToRoute('admin_dashboard');
    }

    #[Route('/admin/new-users', name: 'admin_new_users')]
    #[IsGranted('ROLE_ADMIN')]
    public function newUsers(UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $newUsers = $userRepository->findBy(['isNew' => true]);
        $allUsers = $userRepository->findAll();
        
        // Get decline notifications for admin history
        $user = $this->getUser();
        $declineNotifications = [];
        if ($user) {
            $sql = 'SELECT n.* FROM notification n WHERE n.recipient_id = ? AND n.type = "decline" ORDER BY n.created_at DESC LIMIT 20';
            $stmt = $entityManager->getConnection()->prepare($sql);
            $result = $stmt->executeQuery([$user->getId()]);
            $notificationData = $result->fetchAllAssociative();
            
            $notificationRepository = $entityManager->getRepository(Notification::class);
            foreach ($notificationData as $data) {
                $notification = $notificationRepository->find($data['id']);
                if ($notification) {
                    $declineNotifications[] = $notification;
                }
            }
        }
        
        return $this->render('admin_new_users.html.twig', [
            'new_users' => $newUsers,
            'all_users' => $allUsers,
            'decline_notifications' => $declineNotifications
        ]);
    }

    #[Route('/admin/home', name: 'admin_home')]
    public function home(OpportunityRepository $opportunityRepository): Response
    {
        $opportunities = $opportunityRepository->createQueryBuilder('o')
            ->where('o.notifiedToAdmin = :notified')
            ->setParameter('notified', true)
            ->getQuery()
            ->getResult();
        return $this->render('admin_home.html.twig', [
            'opportunities' => $opportunities
        ]);
    }

    #[Route('/admin/profile', name: 'admin_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, UserRepository $userRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        if ($request->isMethod('POST')) {
            $name = $request->request->get('profile_name');
            if ($name !== null) {
                $user->setName($name);
                $userRepository->save($user, true);
            }
            $this->addFlash('success', 'Profil mis à jour !');
            return $this->redirectToRoute('admin_profile');
        }
        return $this->render('admin_profile.html.twig');
    }

    #[Route('/admin/change-password', name: 'admin_change_password')]
    public function changePassword(Request $request): Response
    {
        // Affiche un formulaire de changement de mot de passe
        return $this->render('admin/change_password.html.twig');
    }

    #[Route('/admin/notification/{id}/mark-read', name: 'admin_mark_notification_read', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function markNotificationRead(int $id, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['success' => false, 'error' => 'Not authenticated'], 403);
        }

        $notification = $entityManager->getRepository(Notification::class)->find($id);
        if (!$notification || $notification->getRecipient() !== $user) {
            return $this->json(['success' => false, 'error' => 'Notification not found'], 404);
        }

        $notification->setIsRead(true);
        $entityManager->flush();

        return $this->json(['success' => true]);
    }
} 