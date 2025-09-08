<?php

namespace App\Controller;

use App\Entity\Notification;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mailer\MailerInterface;
use App\Entity\Opportunity;
use App\Repository\NotificationRepository;
use App\Repository\OpportunityRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/finance')]
#[IsGranted('ROLE_FINANCIAL_TEAM')]
class FinanceDashboardController extends AbstractController
{
    #[Route('', name: 'finance_dashboard')]
    public function index(OpportunityRepository $opportunityRepo): Response
    {
        $user = $this->getUser();
        
        // Get opportunities assigned to this finance user
        $assignedOpportunities = $opportunityRepo->findBy(['assignedFinance' => $user]);
        
        // Get opportunities notified to finance but not yet assigned
        $notifiedOpportunities = $opportunityRepo->findBy(['notifiedToFinance' => true, 'assignedFinance' => null]);
        
        return $this->render('finance/dashboard.html.twig', [
            'assignedOpportunities' => $assignedOpportunities,
            'notifiedOpportunities' => $notifiedOpportunities,
        ]);
    }
    
    #[Route('/opportunity/approve/{id}', name: 'finance_approve_opportunity')]
    public function approveOpportunity(
        Opportunity $opportunity, 
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
        NotificationRepository $notificationRepository,
        Request $request
    ): Response
    {
        $user = $this->getUser();
        if (!$user) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'error' => 'Vous devez être connecté pour effectuer cette action.'], 403);
            }
            $this->addFlash('error', 'Vous devez être connecté pour effectuer cette action.');
            return $this->redirectToRoute('app_login');
        }
        
        // Verify the opportunity is available to be assigned
        if ($opportunity->getAssignedFinance() !== null) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'error' => 'Cette opportunité est déjà assignée à un membre de l\'équipe financière.'], 400);
            }
            $this->addFlash('error', 'Cette opportunité est déjà assignée à un membre de l\'équipe financière.');
            return $this->redirectToRoute('finance_dashboard');
        }
        
        // Assign the opportunity to the current finance user
        $opportunity->setAssignedFinance($user);
        $opportunity->setFinanceStatus('in_progress');
        $opportunity->setNotifiedToFinance(false); // Reset notification flag
        
        // Create notifications for RH users about the finance accepting the opportunity
        $rhUsers = $userRepository->findByRole('ROLE_RH');
        $financeName = $user->getName() ?: 'Équipe Financière';
        
        foreach ($rhUsers as $rhUser) {
            $notification = new Notification();
            $notification->setMessage("L'équipe financière ({$financeName}) a accepté l'opportunité '{$opportunity->getTitle()}'.");
            $notification->setType('info');
            $notification->setRecipient($rhUser);
            $notification->setOpportunity($opportunity);
            $notification->setIsRead(false);
            $notification->setCreatedAt(new \DateTime());
            
            $notificationRepository->save($notification, true);
        }
        
        $entityManager->flush();
        
        if ($request->isXmlHttpRequest()) {
            return $this->json([
                'success' => true,
                'message' => 'L\'opportunité a été assignée à votre équipe avec succès.',
                'opportunityId' => $opportunity->getId(),
                'status' => 'in_progress'
            ]);
        }
        
        $this->addFlash('success', 'L\'opportunité a été assignée à votre équipe avec succès.');
        return $this->redirectToRoute('finance_dashboard');
    }
    
    #[Route('/opportunity/decline/{id}', name: 'finance_decline_opportunity')]
    public function declineOpportunity(
        Opportunity $opportunity, 
        Request $request, 
        EntityManagerInterface $entityManager, 
        UserRepository $userRepository, 
        MailerInterface $mailer
    ): Response {
        $user = $this->getUser();
        if (!$user) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'error' => 'Vous devez être connecté pour effectuer cette action.'], 403);
            }
            $this->addFlash('error', 'Vous devez être connecté pour effectuer cette action.');
            return $this->redirectToRoute('app_login');
        }
        
        // Get decline message from request
        $data = json_decode($request->getContent(), true);
        $declineMessage = $data['message'] ?? '';
        
        if (empty(trim($declineMessage))) {
            return $this->json(['success' => false, 'error' => 'Un message de refus est requis'], 400);
        }
        
        // Store decline message and mark as declined (same as technician)
        $opportunity->setFinanceDeclineMessage($declineMessage);
        $opportunity->setNotifiedToFinance(false);
        $opportunity->setFinanceStatus('declined');
        
        // Persist the opportunity changes first
        $entityManager->persist($opportunity);
        
        // Find admin users to notify
        $adminUsers = $userRepository->findByRole('ROLE_ADMIN');
        
        // Create notifications for admin users
        foreach ($adminUsers as $adminUser) {
            $notification = new Notification();
            $notification->setMessage('Finance ' . ($user->getName() ?: $user->getEmail()) . ' a décliné l\'opportunité "' . $opportunity->getName() . '": ' . $declineMessage);
            $notification->setType('decline');
            $notification->setRecipient($adminUser);
            $notification->setOpportunity($opportunity);
            $notification->setIsRead(false);
            $notification->setCreatedAt(new \DateTime());
            
            $entityManager->persist($notification);
            
            // Send email notification to admins
            try {
                $email = (new Email())
                    ->from($this->getParameter('app.email_sender'))
                    ->to($adminUser->getEmail())
                    ->subject('🚫 Opportunité déclinée par l\'équipe finance - ' . $opportunity->getName())
                    ->html($this->renderView('emails/admin_decline_notification.html.twig', [
                        'opportunity' => $opportunity,
                        'financeUser' => $user,
                        'declineMessage' => $declineMessage,
                        'declineType' => 'finance',
                        'app_url' => $request->getSchemeAndHttpHost()
                    ]));
                
                $mailer->send($email);
            } catch (\Exception $e) {
                error_log('Failed to send decline notification email to admin ' . $adminUser->getEmail() . ': ' . $e->getMessage());
            }
        }
        
        $entityManager->flush();
        
        if ($request->isXmlHttpRequest()) {
            return $this->json([
                'success' => true,
                'message' => 'Opportunité déclinée avec succès. L\'administrateur a été notifié.',
                'opportunityId' => $opportunity->getId()
            ]);
        }
        
        $this->addFlash('info', 'Opportunité déclinée avec succès. L\'administrateur a été notifié.');
        return $this->redirectToRoute('finance_dashboard');
    }
    
    #[Route('/opportunity/update-status/{id}', name: 'finance_update_opportunity_status')]
    public function updateOpportunityStatus(
        Opportunity $opportunity, 
        Request $request, 
        EntityManagerInterface $entityManager, 
        UserRepository $userRepository, 
        NotificationRepository $notificationRepository
    ): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Not authenticated'], 403);
        }
        
        if ($opportunity->getAssignedFinance() !== $user) {
            return $this->json(['error' => 'Cette opportunité n\'est pas assignée à votre compte'], 403);
        }
        
        $data = json_decode($request->getContent(), true);
        $newStatus = $data['status'] ?? $request->request->get('status');
        
        $validStatuses = ['in_progress', 'completed', 'cancelled', 'on_hold'];
        if (!in_array($newStatus, $validStatuses)) {
            return $this->json(['error' => 'Statut invalide'], 400);
        }
        
        $oldStatus = $opportunity->getFinanceStatus();
        $opportunity->setFinanceStatus($newStatus);
        
        // Create notifications for RH users about the status change
        $rhUsers = $userRepository->findByRole('ROLE_RH');
        $financeName = $user->getName() ?: 'Équipe Financière';
        $statusLabels = [
            'in_progress' => 'En cours',
            'completed' => 'Terminé',
            'cancelled' => 'Annulé',
            'on_hold' => 'En pause'
        ];
        
        foreach ($rhUsers as $rhUser) {
            $notification = new Notification();
            $notification->setMessage("L'équipe financière ({$financeName}) a mis à jour le statut de l'opportunité '{$opportunity->getTitle()}' vers: {$statusLabels[$newStatus]}.");
            $notification->setType('info');
            $notification->setRecipient($rhUser);
            $notification->setOpportunity($opportunity);
            $notification->setIsRead(false);
            $notification->setCreatedAt(new \DateTime());
            
            $notificationRepository->save($notification, true);
        }
        
        $entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Statut de l\'opportunité mis à jour avec succès',
            'opportunityId' => $opportunity->getId(),
            'status' => $newStatus
        ]);
    }
    
    #[Route('/finance/profile', name: 'finance_profile', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_FINANCIAL_TEAM')]
    public function profile(Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Debug: Afficher l'utilisateur actuel
        error_log('Current user ID: ' . $user->getId());
        error_log('Current user email: ' . $user->getEmail());
        error_log('Current user name: ' . $user->getName());

        // Forcer la récupération de l'utilisateur depuis la base de données
        $freshUser = $userRepository->find($user->getId());
        if (!$freshUser) {
            error_log('User not found in database!');
            return $this->redirectToRoute('app_login');
        }

        error_log('Fresh user name: ' . $freshUser->getName());

        if ($request->isMethod('POST')) {
            $name = $request->request->get('profile_name');
            
            // Debug: Afficher les valeurs reçues
            error_log('Received name from form: ' . $name);
            error_log('Form data: ' . print_r($request->request->all(), true));
            
            if ($name !== null && trim($name) !== '') {
                $trimmedName = trim($name);
                error_log('Setting name to: ' . $trimmedName);
                
                // Mettre à jour le nom dans l'utilisateur actuel et dans la session
                $freshUser->setName($trimmedName);
                $user->setName($trimmedName); // Mettre à jour l'utilisateur en session également
                
                try {
                    $entityManager->flush();
                    error_log('Name saved successfully: ' . $trimmedName);
                    
                    // Vérifier que le nom a été sauvegardé
                    $entityManager->clear();
                    $updatedUser = $userRepository->find($freshUser->getId());
                    error_log('Updated user name: ' . $updatedUser->getName());
                    
                    // Rafraîchir la session avec les nouvelles données
                    $this->container->get('security.token_storage')->getToken()->setUser($updatedUser);
                    
                    $this->addFlash('success', 'Profile updated successfully!');
                } catch (\Exception $e) {
                    error_log('Error saving name: ' . $e->getMessage());
                    error_log('Stack trace: ' . $e->getTraceAsString());
                    $this->addFlash('error', 'Error updating profile: ' . $e->getMessage());
                }
            } else {
                error_log('Name is empty or null');
                $this->addFlash('error', 'Name cannot be empty!');
            }
            return $this->redirectToRoute('finance_dashboard');
        }
        return $this->render('finance/profile.html.twig');
    }

}