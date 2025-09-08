<?php

namespace App\Controller;

use App\Entity\TechnicianFile;
use App\Entity\Opportunity;
use App\Entity\Notification;
use App\Repository\TechnicianFileRepository;
use App\Repository\OpportunityRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[Route('/technician')]
#[IsGranted('ROLE_TECHNICAL_TEAM')]
class TechnicianDashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'technician_dashboard')]
    #[IsGranted('ROLE_TECHNICAL_TEAM')]
    public function dashboard(OpportunityRepository $opportunityRepository, TechnicianFileRepository $fileRepository): Response
    {
        $user = $this->getUser();
        $assignedOpportunities = $opportunityRepository->findByAssignedTechnician($user);
        $notifiedOpportunities = $opportunityRepository->findBy(['notifiedToTechnician' => true, 'assignedTechnician' => null]);
        
        return $this->render('technician/dashboard.html.twig', [
            'assignedOpportunities' => $assignedOpportunities,
            'notifiedOpportunities' => $notifiedOpportunities,
            'files' => $fileRepository->findBy(['uploadedBy' => $user], ['uploadedAt' => 'DESC'])
        ]);
    }
    
    #[Route('/opportunity/{id}', name: 'technician_opportunity_detail')]
    #[IsGranted('ROLE_TECHNICAL_TEAM')]
    public function opportunityDetail(Opportunity $opportunity): Response
    {
        $user = $this->getUser();
        
        // Vérifier que l'opportunité est bien assignée à ce technicien
        if ($opportunity->getAssignedTechnician() !== $user) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas assigné à cette opportunité');
        }
        
        return $this->render('technician/opportunity_detail.html.twig', [
            'opportunity' => $opportunity
        ]);
    }
    
    #[Route('/opportunity/{id}/upload', name: 'technician_upload_file', methods: ['POST'])]
    #[IsGranted('ROLE_TECHNICAL_TEAM')]
    public function uploadFile(
        Opportunity $opportunity, 
        Request $request, 
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();
        
        // Vérifier que l'opportunité est bien assignée à ce technicien
        if ($opportunity->getAssignedTechnician() !== $user) {
            return $this->json(['error' => 'Vous n\'êtes pas assigné à cette opportunité'], 403);
        }
        
        $uploadedFile = $request->files->get('file');
        if (!$uploadedFile) {
            return $this->json(['error' => 'Aucun fichier n\'a été envoyé'], 400);
        }
        
        // Créer un nouveau fichier technicien
        $technicianFile = new TechnicianFile();
        $technicianFile->setOpportunity($opportunity);
        $technicianFile->setUploadedBy($user);
        $technicianFile->setOriginalFilename($uploadedFile->getClientOriginalName());
        $technicianFile->setMimeType($uploadedFile->getMimeType());
        $technicianFile->setSize($uploadedFile->getSize());
        $technicianFile->setUploadedAt(new \DateTime());
        
        // Générer un nom de fichier unique
        $newFilename = uniqid() . '.' . $uploadedFile->getClientOriginalExtension();
        
        // Déplacer le fichier dans le répertoire des uploads
        try {
            $uploadedFile->move(
                $this->getParameter('technician_files_directory'),
                $newFilename
            );
            $technicianFile->setFilename($newFilename);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Erreur lors de l\'upload du fichier: ' . $e->getMessage()], 500);
        }
        
        $entityManager->persist($technicianFile);
        $entityManager->flush();
        
        return $this->json([
            'success' => true,
            'file' => [
                'id' => $technicianFile->getId(),
                'name' => $technicianFile->getOriginalFilename(),
                'size' => $technicianFile->getSize(),
                'uploadedAt' => $technicianFile->getUploadedAt()->format('Y-m-d H:i:s'),
                'downloadUrl' => $this->generateUrl('technician_download_file', ['id' => $technicianFile->getId()])
            ]
        ]);
    }
    
    #[Route('/file/{id}/download', name: 'technician_download_file')]
    #[IsGranted('ROLE_TECHNICAL_TEAM')]
    public function downloadFile(TechnicianFile $file, TechnicianFileRepository $fileRepository): Response
    {
        $user = $this->getUser();
        $opportunity = $file->getOpportunity();
        
        // Vérifier que l'opportunité est bien assignée à ce technicien
        if ($opportunity->getAssignedTechnician() !== $user) {
            throw $this->createAccessDeniedException('Vous n\'êtes pas autorisé à télécharger ce fichier');
        }
        
        $filePath = $this->getParameter('technician_files_directory') . '/' . $file->getFilename();
        
        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('Le fichier n\'existe pas');
        }
        
        $response = new Response(file_get_contents($filePath));
        $disposition = $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $file->getOriginalFilename()
        );
        
        $response->headers->set('Content-Disposition', $disposition);
        $response->headers->set('Content-Type', $file->getMimeType());
        
        return $response;
    }
    
    #[Route('/opportunity/{id}/files', name: 'technician_get_files')]
    #[IsGranted('ROLE_TECHNICAL_TEAM')]
    public function getFiles(Opportunity $opportunity, TechnicianFileRepository $fileRepository): Response
    {
        $user = $this->getUser();
        
        // Vérifier que l'opportunité est bien assignée à ce technicien
        if ($opportunity->getAssignedTechnician() !== $user) {
            return $this->json(['error' => 'Vous n\'êtes pas assigné à cette opportunité'], 403);
        }
        
        $files = $fileRepository->findBy(['opportunity' => $opportunity], ['uploadedAt' => 'DESC']);
        
        $data = [];
        foreach ($files as $file) {
            $data[] = [
                'id' => $file->getId(),
                'name' => $file->getOriginalFilename(),
                'size' => $file->getSize(),
                'uploadedAt' => $file->getUploadedAt()->format('Y-m-d H:i:s'),
                'downloadUrl' => $this->generateUrl('technician_download_file', ['id' => $file->getId()])
            ];
        }

        return $this->json($data);
    }
    
    #[Route('/opportunity/update-status/{id}', name: 'technician_update_opportunity_status', methods: ['POST'])]
    #[IsGranted('ROLE_TECHNICAL_TEAM')]
    public function updateOpportunityStatus(
        Opportunity $opportunity, 
        Request $request, 
        EntityManagerInterface $entityManager, 
        UserRepository $userRepository, 
        MailerInterface $mailer
    ): Response {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Not authenticated'], 403);
        }
        
        // Vérifier que l'opportunité est bien assignée à ce technicien
        if ($opportunity->getAssignedTechnician() !== $user) {
            return $this->json(['error' => 'Cette opportunité n\'est pas assignée à votre compte'], 403);
        }
        
        // Récupérer le nouveau statut depuis JSON ou form data
        $data = json_decode($request->getContent(), true);
        $newStatus = $data['status'] ?? $request->request->get('status');
        
        // Vérifier que le statut est valide
        $validStatuses = ['in_progress', 'completed', 'cancelled', 'on_hold'];
        if (!in_array($newStatus, $validStatuses)) {
            return $this->json(['error' => 'Statut invalide'], 400);
        }
        
        // Mettre à jour le statut de l'opportunité
        $oldStatus = $opportunity->getStatus();
        $opportunity->setStatus($newStatus);
        
        // Créer des notifications pour les utilisateurs RH
        $rhUsers = $userRepository->findByRole('ROLE_RH');
        $technicianName = $user->getName() ?: 'Technicien';
        
        foreach ($rhUsers as $rhUser) {
            // Créer une notification in-app
            $notification = new Notification();
            $notification->setRecipient($rhUser);
            $notification->setOpportunity($opportunity);
            $notification->setType('info');
            $notification->setMessage("Le technicien {$technicianName} a changé le statut de l'opportunité '{$opportunity->getName()}' de '{$oldStatus}' à '{$newStatus}'.");
            $notification->setIsRead(false);
            $notification->setCreatedAt(new \DateTime());
            
            $entityManager->persist($notification);
            
            // Envoyer une notification par email
            try {
                $email = (new Email())
                    ->from($this->getParameter('app.email_sender'))
                    ->to($rhUser->getEmail())
                    ->subject('🔄 Mise à jour du statut - ' . $opportunity->getName())
                    ->html($this->renderView('emails/technician_opportunity_status_update.html.twig', [
                        'opportunity' => $opportunity,
                        'technician' => $user,
                        'oldStatus' => $oldStatus,
                        'newStatus' => $newStatus,
                        'app_url' => $request->getSchemeAndHttpHost()
                    ]));
                
                $mailer->send($email);
            } catch (\Exception $e) {
                error_log('Failed to send status update email to ' . $rhUser->getEmail() . ': ' . $e->getMessage());
            }
        }
        
        $entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Statut de l\'opportunité mis à jour avec succès',
            'opportunityId' => $opportunity->getId(),
            'status' => $newStatus
        ]);
    }

    #[Route('/opportunity/decline/{id}', name: 'technician_decline_opportunity', methods: ['POST'])]
    #[IsGranted('ROLE_TECHNICAL_TEAM')]
    public function declineOpportunity(
        Opportunity $opportunity, 
        Request $request, 
        EntityManagerInterface $entityManager, 
        UserRepository $userRepository, 
        MailerInterface $mailer
    ): Response {
        $user = $this->getUser();
        
        // Get decline message from request
        $data = json_decode($request->getContent(), true);
        $declineMessage = $data['message'] ?? '';
        
        if (empty(trim($declineMessage))) {
            return $this->json(['error' => 'Un message de refus est requis'], 400);
        }
        
        // Store decline message and mark as declined
        $opportunity->setTechnicianDeclineMessage($declineMessage);
        $opportunity->addDeclinedBy($user, $declineMessage);
        
        // Find admin users to notify
        $adminUsers = $userRepository->findByRole('ROLE_ADMIN');
        
        // Create notifications for admin users
        foreach ($adminUsers as $adminUser) {
            $notification = new Notification();
            $notification->setMessage('Technicien ' . ($user->getName() ?: $user->getEmail()) . ' a décliné l\'opportunité "' . $opportunity->getName() . '": ' . $declineMessage);
            $notification->setType('decline');
            $notification->setRecipient($adminUser);
            $notification->setOpportunity($opportunity);
            $notification->setIsRead(false);
            
            $entityManager->persist($notification);
            
            // Send email notification to admins
            try {
                $email = (new Email())
                    ->from($this->getParameter('app.email_sender'))
                    ->to($adminUser->getEmail())
                    ->subject('🚫 Opportunité déclinée par un technicien - ' . $opportunity->getName())
                    ->html($this->renderView('emails/admin_decline_notification.html.twig', [
                        'opportunity' => $opportunity,
                        'technician' => $user,
                        'declineMessage' => $declineMessage,
                        'declineType' => 'technician',
                        'app_url' => $request->getSchemeAndHttpHost()
                    ]));
                
                $mailer->send($email);
            } catch (\Exception $e) {
                error_log('Failed to send decline notification email to admin ' . $adminUser->getEmail() . ': ' . $e->getMessage());
            }
        }
        
        $entityManager->flush();
        
        return $this->json([
            'success' => true,
            'message' => 'Opportunité déclinée avec succès. L\'administrateur a été notifié.'
        ]);
    }
}
