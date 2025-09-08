<?php

namespace App\Controller\Technician;

use App\Entity\Notification;
use App\Entity\Opportunity;
use App\Entity\TechnicianFile;
use App\Form\TechnicianFileType;
use App\Repository\NotificationRepository;
use App\Repository\OpportunityRepository;
use App\Repository\TechnicianFileRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\RedirectResponse;

#[Route('/technician')]
#[IsGranted('ROLE_TECHNICAL_TEAM')]
class TechnicianDashboardController extends AbstractController
{
    #[Route('', name: 'technician_dashboard')]
    public function index(OpportunityRepository $opportunityRepo, TechnicianFileRepository $fileRepo): Response
    {
        $user = $this->getUser();
        
        // Get opportunities assigned to this technician
        $assignedOpportunities = $opportunityRepo->findBy(['assignedTechnician' => $user]);
        
        // Get opportunities notified to technicians but not yet assigned
        $notifiedOpportunities = $opportunityRepo->findBy(['notifiedToTechnician' => true, 'assignedTechnician' => null]);
        
        return $this->render('technician/dashboard.html.twig', [
            'assignedOpportunities' => $assignedOpportunities,
            'notifiedOpportunities' => $notifiedOpportunities,
            'files' => $fileRepo->findBy(['uploadedBy' => $user], ['uploadedAt' => 'DESC']),
        ]);
    }
    
    #[Route('/opportunities', name: 'technician_opportunities')]
    public function manageOpportunities(OpportunityRepository $opportunityRepo): Response
    {
        $user = $this->getUser();
        
        // Get opportunities assigned to this technician
        $assignedOpportunities = $opportunityRepo->findBy(['assignedTechnician' => $user]);
        
        // Get opportunities notified to technicians but not yet assigned
        $notifiedOpportunities = $opportunityRepo->findBy(['notifiedToTechnician' => true, 'assignedTechnician' => null]);
        
        return $this->render('technician/opportunities.html.twig', [
            'assignedOpportunities' => $assignedOpportunities,
            'notifiedOpportunities' => $notifiedOpportunities,
        ]);
    }
    
    #[Route('/opportunity/approve/{id}', name: 'technician_approve_opportunity')]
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
        if ($opportunity->getAssignedTechnician() !== null) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'error' => 'Cette opportunité est déjà assignée à un technicien.'], 400);
            }
            $this->addFlash('error', 'Cette opportunité est déjà assignée à un technicien.');
            return $this->redirectToRoute('technician_dashboard');
        }
        
        // Assign the opportunity to the current technician
        $opportunity->setAssignedTechnician($user);
        $opportunity->setStatus('in_progress');
        $opportunity->setNotifiedToTechnician(false); // Reset notification flag
        
        // Create notifications for RH users about the technician accepting the opportunity
        $rhUsers = $userRepository->findByRole('ROLE_RH');
        $technicianName = $user->getName() ?: 'Technicien';
        
        foreach ($rhUsers as $rhUser) {
            $notification = new Notification();
            $notification->setMessage("Le technicien {$technicianName} a accepté l'opportunité '{$opportunity->getTitle()}'.");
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
                'message' => 'L\'opportunité a été assignée à votre compte avec succès.',
                'opportunityId' => $opportunity->getId(),
                'status' => 'in_progress'
            ]);
        }
        
        $this->addFlash('success', 'L\'opportunité a été assignée à votre compte avec succès.');
        return $this->redirectToRoute('technician_dashboard');
    }
    
    #[Route('/opportunity/decline/{id}', name: 'technician_decline_opportunity')]
    public function declineOpportunity(Opportunity $opportunity, Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'error' => 'Vous devez être connecté pour effectuer cette action.'], 403);
            }
            $this->addFlash('error', 'Vous devez être connecté pour effectuer cette action.');
            return $this->redirectToRoute('app_login');
        }
        
        // Mark the opportunity as declined by this technician
        $opportunity->addDeclinedBy($user);
        
        // If this technician was the only one notified, reset the notification flag
        // Otherwise, keep it notified for other technicians
        if ($opportunity->getDeclinedTechnicians()->count() == 1) {
            $opportunity->setNotifiedToTechnician(false);
        }
        
        $entityManager->flush();
        
        if ($request->isXmlHttpRequest()) {
            return $this->json([
                'success' => true,
                'message' => 'Vous avez décliné cette opportunité.',
                'opportunityId' => $opportunity->getId()
            ]);
        }
        
        $this->addFlash('info', 'Vous avez décliné cette opportunité.');
        return $this->redirectToRoute('technician_dashboard');
    }
}
