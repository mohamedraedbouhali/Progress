<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Entity\Opportunity;
use App\Entity\User;
use App\Entity\RHFile;

use App\Repository\OpportunityRepository;
use App\Repository\RHFileRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\UserRepository;
use App\Repository\NotificationRepository;
use App\Repository\OpportunityFileRepository;
use Symfony\Bridge\Twig\Attribute\Template;
use Twig\Environment;
use App\Entity\OpportunityFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RHDashboardController extends AbstractController
{
    #[Route('/rh/home', name: 'rh_home')]
    #[IsGranted('ROLE_RH')]
    public function home(): Response
    {
        // Redirect to the main dashboard instead of showing duplicate page
        return $this->redirectToRoute('rh_dashboard');
    }
    
    #[Route('/rh/inform-tech/{id}', name: 'rh_inform_tech', methods: ['POST'])]
    #[IsGranted('ROLE_RH')]
    public function informTech(int $id, OpportunityRepository $opportunityRepository, EntityManagerInterface $entityManager, MailerInterface $mailer, UserRepository $userRepository): Response
    {
        $opportunity = $opportunityRepository->find($id);
        if (!$opportunity) {
            $this->addFlash('error', 'Opportunity not found');
            return $this->redirectToRoute('rh_dashboard');
        }
        
        if ($opportunity->getNotifiedToTechnician()) {
            $this->addFlash('info', 'This opportunity has already been notified to the technical team.');
            return $this->redirectToRoute('rh_dashboard');
        }
        
        $user = $this->getUser();
        
        // Set the notifiedToTechnician flag to true
        $opportunity->setNotifiedToTechnician(true);
        $entityManager->flush();
        
        // Find all technical team members
        $technicians = $userRepository->findByRole('ROLE_TECHNICAL_TEAM');
        
        // Send email to technical team members
        try {
            foreach ($technicians as $technician) {
                $email = (new Email())
                    ->from($this->getParameter('app.email_sender'))
                    ->to($technician->getEmail())
                    ->subject('RH Notification - New Opportunity for Technical Review: ' . $opportunity->getName())
                    ->html($this->renderView('emails/rh_inform_tech_notification_en.html.twig', [
                        'rh_user' => $user,
                        'opportunity' => $opportunity
                    ]));
                
                error_log('Attempting to send email to technician: ' . $technician->getEmail());
                $mailer->send($email);
                error_log('Email sent successfully to technician!');
            }
            
            $this->addFlash('success', 'Technical team has been notified about this opportunity');
        } catch (\Exception $e) {
            error_log('Email error: ' . $e->getMessage());
            error_log('Email error details: ' . $e->getTraceAsString());
            $this->addFlash('warning', 'Opportunity marked as notified, but email could not be sent. Error: ' . $e->getMessage());
            $this->addFlash('info', 'Please check email configuration in .env.local or contact system administrator.');
        }
        
        return $this->redirectToRoute('rh_dashboard');
    }

    #[Route('/rh/dashboard', name: 'rh_dashboard')]
    #[IsGranted('ROLE_RH')]
    public function dashboard(OpportunityRepository $opportunityRepository, NotificationRepository $notificationRepository, OpportunityFileRepository $fileRepository): Response
    {
        $opportunities = $opportunityRepository->findAll();
        $notifications = $notificationRepository->findUnreadByUser($this->getUser());

        // Get files for each opportunity
        $opportunityFiles = [];
        foreach ($opportunities as $opportunity) {
            $opportunityFiles[$opportunity->getId()] = $fileRepository->findByOpportunity($opportunity);
        }

        return $this->render('rh_dashboard.html.twig', [
            'opportunities' => $opportunities,
            'notifications' => $notifications,
            'opportunityFiles' => $opportunityFiles
        ]);
    }

    #[Route('/rh/add-opportunity-page', name: 'rh_add_opportunity_page', methods: ['GET'])]
    public function addOpportunityPage(): Response
    {
        return $this->render('rh_add_opportunity.html.twig');
    }

    #[Route('/rh/mark-notification-read/{id}', name: 'rh_mark_notification_read', methods: ['POST'])]
    public function markNotificationAsRead(
        int $id,
        NotificationRepository $notificationRepository,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $notification = $notificationRepository->find($id);
        
        if (!$notification || $notification->getRecipient() !== $this->getUser()) {
            return new JsonResponse(['success' => false, 'message' => 'Notification not found'], 404);
        }
        
        $notification->setIsRead(true);
        $entityManager->persist($notification);
        $entityManager->flush();
        
        return new JsonResponse(['success' => true]);
    }

    #[Route('/rh/add-opportunity', name: 'rh_add_opportunity', methods: ['POST'])]
    public function addOpportunity(Request $request, EntityManagerInterface $entityManager, OpportunityFileRepository $fileRepository): Response
    {
        $opportunity = new Opportunity();
        $opportunityName = $request->request->get('opportunityName');
        $opportunity->setName($opportunityName);
        // Set the title field to the same value as the name if no separate title field is provided
        $opportunity->setTitle($opportunityName);
        $opportunity->setCompany($request->request->get('companyName'));
        $opportunity->setContact($request->request->get('contactPerson'));
        $opportunity->setValue((int)$request->request->get('opportunityValue'));
        $opportunity->setCloseDate(new \DateTime($request->request->get('closeDate'), new \DateTimeZone('Africa/Tunis')));
        $opportunity->setDescription($request->request->get('description') ?: '');
        $opportunity->setStatus('en cours');
        $opportunity->setCreatedBy($this->getUser());
        $opportunity->setNotifiedToAdmin(false);
        
        $entityManager->persist($opportunity);
        $entityManager->flush();
        
        // Handle PDF file upload if provided
        $uploadedFile = $request->files->get('pdfFile');
        if ($uploadedFile) {
            try {
                // Validate file type
                if ($uploadedFile->getMimeType() !== 'application/pdf') {
                    throw new \Exception('Only PDF files are allowed.');
                }
                
                // Validate file size (10MB limit)
                if ($uploadedFile->getSize() > 10 * 1024 * 1024) {
                    throw new \Exception('File size must be less than 10MB.');
                }
                
                // Generate unique filename
                $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = transliterator_transliterate('Any-Latin; Latin-ASCII', $originalFilename);
                $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '', $safeFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.pdf';
                
                // Move file to uploads directory
                $uploadsDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/pdfs/';
                if (!is_dir($uploadsDirectory)) {
                    mkdir($uploadsDirectory, 0777, true);
                }
                
                $uploadedFile->move($uploadsDirectory, $newFilename);
                
                // Create OpportunityFile entity
                $opportunityFile = new OpportunityFile();
                $opportunityFile->setFilename($newFilename);
                $opportunityFile->setOriginalFilename($uploadedFile->getClientOriginalName());
                $opportunityFile->setFileSize($uploadedFile->getSize());
                $opportunityFile->setMimeType($uploadedFile->getMimeType());
                $opportunityFile->setOpportunity($opportunity);
                $opportunityFile->setUploadedBy($this->getUser());
                
                $entityManager->persist($opportunityFile);
                $entityManager->flush();
                
                $this->addFlash('success', '📄 PDF file uploaded successfully!');
            } catch (\Exception $e) {
                $this->addFlash('warning', '⚠️ PDF upload failed: ' . $e->getMessage());
            }
        }
        
        $this->addFlash('success', '✅ Opportunity added successfully!');
        
        return $this->redirectToRoute('rh_dashboard');
    }

    #[Route('/rh/delete-opportunity/{id}', name: 'rh_delete_opportunity', methods: ['POST'])]
    public function deleteOpportunity(int $id, OpportunityRepository $opportunityRepository, EntityManagerInterface $entityManager): Response
    {
        // Augmenter le temps d'exécution pour cette opération
        set_time_limit(300); // 5 minutes

        $opportunity = $opportunityRepository->find($id);
        if (!$opportunity) {
            $this->addFlash('error', '❌ Opportunity not found!');
            return $this->redirectToRoute('rh_dashboard');
        }

        try {
            error_log("Starting deletion of opportunity ID: {$id} - {$opportunity->getName()}");

            // Supprimer d'abord les fichiers physiques avant la suppression en cascade
            foreach ($opportunity->getFiles() as $file) {
                try {
                    $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/pdfs/' . $file->getFilename();
                    if (file_exists($filePath)) {
                        unlink($filePath);
                        error_log("Deleted physical file: " . $file->getFilename());
                    }
                } catch (\Exception $e) {
                    error_log("Error deleting physical file {$file->getFilename()}: " . $e->getMessage());
                    // Continue même si un fichier ne peut pas être supprimé
                }
            }

            // Supprimer l'opportunité - les cascades s'occuperont des fichiers et notifications
            $entityManager->remove($opportunity);
            $entityManager->flush();

            error_log("Opportunity and related data deleted successfully");

            $this->addFlash('success', '✅ Opportunity deleted successfully!');
            return $this->redirectToRoute('rh_dashboard');

        } catch (\Exception $e) {
            error_log("Error during deletion: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());

            $this->addFlash('error', '❌ Error deleting opportunity: ' . $e->getMessage());
            return $this->redirectToRoute('rh_dashboard');
        }
    }

    #[Route('/rh/edit-opportunity-page/{id}', name: 'rh_edit_opportunity_page', methods: ['GET'])]
    #[IsGranted('ROLE_RH')]
    public function editOpportunityPage(int $id, OpportunityRepository $opportunityRepository): Response
    {
        $opportunity = $opportunityRepository->find($id);
        if (!$opportunity) {
            $this->addFlash('error', "L'opportunité n'a pas été trouvée.");
            return $this->redirectToRoute('rh_home');
        }
        
        return $this->render('rh_edit_opportunity.html.twig', [
            'opportunity' => $opportunity
        ]);
    }

    #[Route('/rh/edit-opportunity/{id}', name: 'rh_edit_opportunity', methods: ['POST'])]
    #[IsGranted('ROLE_RH')]
    public function editOpportunity(int $id, Request $request, OpportunityRepository $opportunityRepository, EntityManagerInterface $entityManager, MailerInterface $mailer): Response
    {
        $opportunity = $opportunityRepository->find($id);
        if (!$opportunity) {
            return new JsonResponse(['success' => false, 'error' => 'Opportunity not found'], 404);
        }

        $opportunityName = $request->request->get('opportunityName');
        $opportunity->setName($opportunityName);
        // Set the title field to the same value as the name
        $opportunity->setTitle($opportunityName);
        $opportunity->setCompany($request->request->get('companyName'));
        $opportunity->setContact($request->request->get('contactPerson'));
        $opportunity->setValue((int)$request->request->get('opportunityValue'));
        $opportunity->setCloseDate(new \DateTime($request->request->get('closeDate'), new \DateTimeZone('Africa/Tunis')));
        $opportunity->setDescription($request->request->get('description') ?: '');
        
        // Check if admin should be informed
        $wasNotified = $opportunity->getNotifiedToAdmin();
        $shouldNotify = $request->request->has('informAdmin');
        $opportunity->setNotifiedToAdmin($shouldNotify);
        
        $entityManager->flush();
        
        // Send email to admin if checkbox is checked and wasn't previously notified
        if ($shouldNotify && !$wasNotified) {
            try {
                $email = (new Email())
                    ->from($this->getParameter('app.email_sender'))
                    ->to($this->getParameter('app.admin_email'))
                    ->subject('RH Notification - Updated Opportunity')
                    ->html($this->renderView('emails/rh_opportunity_update_en.html.twig', [
                        'rh_user' => $this->getUser(),
                        'opportunities' => [$opportunity]
                    ]));

                error_log('Attempting to send email to admin@gmail.com');
                $mailer->send($email);
                error_log('Email sent successfully!');
                return new JsonResponse(['success' => true, 'message' => 'Opportunity updated and administrator has been notified!']);
            } catch (\Exception $e) {
                error_log('Email error: ' . $e->getMessage());
                error_log('Email error details: ' . $e->getTraceAsString());
                return new JsonResponse([
                    'success' => true, 
                    'message' => 'Opportunity updated successfully!',
                    'warning' => 'Admin notification email could not be sent. Please check email configuration or contact system administrator.'
                ]);
            }
        }

        return new JsonResponse(['success' => true, 'message' => 'Opportunity updated successfully!']);
    }

    #[Route('/rh/profile', name: 'rh_profile', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_RH')]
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
            return $this->redirectToRoute('rh_dashboard');
        }
        return $this->render('rh_profile.html.twig');
    }



    #[Route('/rh/inform-admin', name: 'inform_admin', methods: ['POST'])]
    public function informAdmin(OpportunityRepository $opportunityRepository, EntityManagerInterface $entityManager, MailerInterface $mailer): Response
    {
        $opportunities = $opportunityRepository->findAll();
        $user = $this->getUser();
        $notifiedCount = 0;

        foreach ($opportunities as $opportunity) {
            if (!$opportunity->getNotifiedToAdmin()) {
                $opportunity->setNotifiedToAdmin(true);
                $notifiedCount++;
            }
        }

        if ($notifiedCount > 0) {
            $entityManager->flush();
        }

        // Send an email to the administrator in English
        try {
            $email = (new Email())
                ->from($this->getParameter('app.email_sender'))
                ->to($this->getParameter('app.admin_email'))
                ->subject('RH Notification - New Opportunities Available')
                ->html($this->renderView('emails/rh_inform_notification_en.html.twig', [
                    'rh_user' => $user,
                    'opportunities_count' => $notifiedCount,
                    'opportunities' => $opportunities
                ]));

            error_log('Attempting to send email to admin@gmail.com');
            $mailer->send($email);
            error_log('Email sent successfully!');
            $this->addFlash('success', 'Bien reçu ! Les opportunités ont été envoyées à l\'administrateur.');
        } catch (\Exception $e) {
            error_log('Email error: ' . $e->getMessage());
                error_log('Email error details: ' . $e->getTraceAsString());
                $this->addFlash('warning', 'Les opportunités ont été marquées comme notifiées, mais l\'email n\'a pas pu être envoyé. Erreur: ' . $e->getMessage());
                $this->addFlash('info', 'Vérifiez la configuration email dans .env.local ou contactez l\'administrateur système.');
        }

        return $this->redirectToRoute('rh_home');
    }

    #[Route('/rh/inform-admin/{id}', name: 'rh_inform_admin', methods: ['POST'])]
    #[IsGranted('ROLE_RH')]
    public function informAdminForOpportunity(int $id, OpportunityRepository $opportunityRepository, EntityManagerInterface $entityManager, MailerInterface $mailer): Response
    {
        $opportunity = $opportunityRepository->find($id);
        
        if (!$opportunity) {
            $this->addFlash('error', 'Opportunity not found.');
            return $this->redirectToRoute('rh_dashboard');
        }

        if ($opportunity->getNotifiedToAdmin()) {
            $this->addFlash('info', 'This opportunity has already been notified to the administrator.');
            return $this->redirectToRoute('rh_dashboard');
        }

        $user = $this->getUser();
        
        // Mark the opportunity as notified
        $opportunity->setNotifiedToAdmin(true);
        $entityManager->flush();

        // Send email to administrator in English
        try {
            $email = (new Email())
                ->from($this->getParameter('app.email_sender'))
                ->to($this->getParameter('app.admin_email'))
                ->subject('RH Notification - New Opportunity: ' . $opportunity->getName())
                ->html($this->renderView('emails/rh_inform_single_opportunity_en.html.twig', [
                    'rh_user' => $user,
                    'opportunity' => $opportunity
                ]));

            error_log('Attempting to send email to admin about opportunity: ' . $opportunity->getName());
            $mailer->send($email);
            error_log('Email sent successfully!');
            $this->addFlash('success', 'Administrator has been notified about this opportunity.');
        } catch (\Exception $e) {
            error_log('Email error: ' . $e->getMessage());
            error_log('Email error details: ' . $e->getTraceAsString());
            $this->addFlash('warning', 'Opportunity marked as notified, but email could not be sent. Error: ' . $e->getMessage());
            $this->addFlash('info', 'Please check email configuration in .env.local or contact system administrator.');
        }

        return $this->redirectToRoute('rh_dashboard');
    }

    #[Route('/rh/inform-finance/{id}', name: 'rh_inform_finance', methods: ['POST'])]
    #[IsGranted('ROLE_RH')]
    public function informFinance(int $id, OpportunityRepository $opportunityRepository, EntityManagerInterface $entityManager, MailerInterface $mailer, UserRepository $userRepository): Response
    {
        $opportunity = $opportunityRepository->find($id);
        if (!$opportunity) {
            $this->addFlash('error', 'Opportunity not found');
            return $this->redirectToRoute('rh_dashboard');
        }
        
        if ($opportunity->getNotifiedToFinance()) {
            $this->addFlash('info', 'This opportunity has already been notified to the finance team.');
            return $this->redirectToRoute('rh_dashboard');
        }
        
        $user = $this->getUser();
        
        // Set the notifiedToFinance flag to true
        $opportunity->setNotifiedToFinance(true);
        $entityManager->flush();
        
        // Find all finance team members
        $financeTeam = $userRepository->findByRole('ROLE_FINANCIAL_TEAM');
        
        // Send email to finance team members
        try {
            foreach ($financeTeam as $financeUser) {
                $email = (new Email())
                    ->from($this->getParameter('app.email_sender'))
                    ->to($financeUser->getEmail())
                    ->subject('RH Notification - New Opportunity for Financial Review: ' . $opportunity->getName())
                    ->html($this->renderView('emails/rh_inform_finance_notification.html.twig', [
                        'rh_user' => $user,
                        'opportunity' => $opportunity
                    ]));
                
                error_log('Attempting to send email to finance team: ' . $financeUser->getEmail());
                $mailer->send($email);
                error_log('Email sent successfully to finance team!');
            }
            
            $this->addFlash('success', 'Finance team has been notified about this opportunity');
        } catch (\Exception $e) {
            error_log('Email error: ' . $e->getMessage());
            error_log('Email error details: ' . $e->getTraceAsString());
            $this->addFlash('warning', 'Opportunity marked as notified, but email could not be sent. Error: ' . $e->getMessage());
            $this->addFlash('info', 'Please check email configuration in .env.local or contact system administrator.');
        }
        
        return $this->redirectToRoute('rh_dashboard');
    }

    #[Route('/rh/inform-admin-multiple', name: 'rh_inform_admin_multiple', methods: ['POST'])]
    #[IsGranted('ROLE_RH')]
    public function informAdminForMultipleOpportunities(Request $request, OpportunityRepository $opportunityRepository, EntityManagerInterface $entityManager, MailerInterface $mailer): JsonResponse
    {
        $opportunityIds = $request->request->get('opportunityIds', []);
        
        if (empty($opportunityIds)) {
            return new JsonResponse(['success' => false, 'error' => 'No opportunities selected']);
        }

        $opportunities = $opportunityRepository->findBy(['id' => $opportunityIds]);
        $user = $this->getUser();
        $notifiedCount = 0;
        $alreadyNotifiedCount = 0;

        foreach ($opportunities as $opportunity) {
            if (!$opportunity->getNotifiedToAdmin()) {
                $opportunity->setNotifiedToAdmin(true);
                $notifiedCount++;
            } else {
                $alreadyNotifiedCount++;
            }
        }

        if ($notifiedCount > 0) {
            $entityManager->flush();
        }

        // Send email to administrator in English
        try {
            $email = (new Email())
                ->from($this->getParameter('app.email_sender'))
                ->to($this->getParameter('app.admin_email'))
                ->subject('RH Notification - Multiple New Opportunities')
                ->html($this->renderView('emails/rh_inform_multiple_opportunities_en.html.twig', [
                    'rh_user' => $user,
                    'opportunities' => $opportunities,
                    'notified_count' => $notifiedCount,
                    'already_notified_count' => $alreadyNotifiedCount
                ]));

            error_log('Attempting to send email to admin about multiple opportunities');
            $mailer->send($email);
            error_log('Email sent successfully!');
            
            $message = "Administrator has been notified about {$notifiedCount} opportunity(ies)";
            if ($alreadyNotifiedCount > 0) {
                $message .= " ({$alreadyNotifiedCount} were already notified)";
            }
            
            return new JsonResponse(['success' => true, 'message' => $message]);
        } catch (\Exception $e) {
            error_log('Email error: ' . $e->getMessage());
            error_log('Email error details: ' . $e->getTraceAsString());
            
            $message = "⚠️ Opportunities marked as notified, but email could not be sent. Error: " . $e->getMessage();
            return new JsonResponse(['success' => false, 'error' => $message]);
        }
    }

    #[Route('/rh/upload-pdf/{id}', name: 'rh_upload_pdf', methods: ['POST'])]
    public function uploadPdf(Request $request, Opportunity $opportunity, EntityManagerInterface $entityManager, MailerInterface $mailer): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_RH');

        $file = $request->files->get('pdfFile');

        if (!$file) {
            return new JsonResponse(['success' => false, 'error' => 'No file uploaded']);
        }
        
        error_log('File received: ' . $file->getClientOriginalName() . ' (' . $file->getSize() . ' bytes)');
        
        if ($file->getMimeType() !== 'application/pdf') {
            error_log('Invalid file type: ' . $file->getMimeType());
            return new JsonResponse(['success' => false, 'error' => 'Only PDF files are allowed']);
        }
        

        
        try {
            // Create uploads directory if it doesn't exist
            $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/pdfs/';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0777, true);
            }

            // Store file info before moving
            $originalFilename = $file->getClientOriginalName();
            $mimeType = $file->getMimeType();
            $fileSize = $file->getSize();

            // Generate unique filename
            $filename = uniqid() . '_' . $originalFilename;
            $fullPath = $uploadsDir . $filename;

            // Move file to uploads directory
            $file->move($uploadsDir, $filename);

            error_log('File moved to: ' . $fullPath);

            // Save file info to database
            $opportunityFile = null;
            try {
                $opportunityFile = new OpportunityFile();
                $opportunityFile->setFilename($filename);
                $opportunityFile->setOriginalFilename($originalFilename);
                $opportunityFile->setMimeType($mimeType);
                $opportunityFile->setFileSize($fileSize);
                $opportunityFile->setOpportunity($opportunity);
                $opportunityFile->setUploadedBy($this->getUser());

                $entityManager->persist($opportunityFile);
                $entityManager->flush();

                error_log('PDF file saved to database with ID: ' . $opportunityFile->getId());
            } catch (\Exception $e) {
                error_log('Failed to save file to database: ' . $e->getMessage());
                // Create a temporary file object for email (without saving to DB)
                $opportunityFile = new OpportunityFile();
                $opportunityFile->setFilename($filename);
                $opportunityFile->setOriginalFilename($originalFilename);
                $opportunityFile->setMimeType($mimeType);
                $opportunityFile->setFileSize($fileSize);
                // Set a temporary ID for email template
                $reflection = new \ReflectionClass($opportunityFile);
                $property = $reflection->getProperty('id');
                $property->setAccessible(true);
                $property->setValue($opportunityFile, 999);
            }



            // Send email notification to admin when PDF is uploaded
            try {
                // Find admin users
                $adminUsers = $entityManager->getRepository(User::class)->findByRole('ROLE_ADMIN');
                $adminEmails = [];
                foreach ($adminUsers as $admin) {
                    if ($admin->getEmail()) {
                        $adminEmails[] = $admin->getEmail();
                    }
                }

                if (!empty($adminEmails)) {
                    $email = (new Email())
                        ->from($this->getParameter('app.email_sender'))
                        ->replyTo($this->getUser()->getEmail())
                        ->to(...$adminEmails)
                        ->subject('📄 New PDF Uploaded - Opportunity: ' . $opportunity->getName())
                        ->html($this->renderView('emails/pdf_upload_notification.html.twig', [
                            'opportunity' => $opportunity,
                            'file' => $opportunityFile,
                            'uploadedBy' => $this->getUser(),
                            'uploadDate' => new \DateTime(),
                            'app_url' => $request->getSchemeAndHttpHost()
                        ]));

                    $mailer->send($email);
                }
            } catch (\Exception $e) {
                // Log error but don't fail the upload
                error_log('Failed to send PDF upload notification email: ' . $e->getMessage());
            }

            return new JsonResponse(['success' => true, 'message' => 'File uploaded successfully! Administrator has been notified and can download the file from the email.']);

        } catch (\Exception $e) {
            error_log('Upload error: ' . $e->getMessage());
            return new JsonResponse(['success' => false, 'error' => 'Upload failed: ' . $e->getMessage()]);
        }
    }

    #[Route('/rh/send-document', name: 'rh_send_document', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_RH')]
    public function sendDocument(Request $request, EntityManagerInterface $entityManager, MailerInterface $mailer): Response
    {
        if ($request->isMethod('POST')) {
            try {
                $subject = $request->request->get('subject');
                $message = $request->request->get('message');
                $opportunityId = $request->request->get('opportunityId');

                if (empty($message)) {
                    $this->addFlash('error', 'Message is required');
                    return $this->redirectToRoute('rh_send_document');
                }

                // Get opportunity details if specified
                $opportunity = null;
                if ($opportunityId) {
                    $opportunity = $entityManager->getRepository(Opportunity::class)->find($opportunityId);
                }

                // Handle file attachment
                $attachmentPath = null;
                $attachmentName = null;
                $uploadedFile = $request->files->get('attachment');

                if ($uploadedFile) {
                    // Validate file
                    $allowedMimeTypes = [
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'image/jpeg',
                        'image/png',
                        'text/plain',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
                    ];

                    if (!in_array($uploadedFile->getMimeType(), $allowedMimeTypes)) {
                        $this->addFlash('error', 'File type not allowed. Supported: PDF, DOC, DOCX, JPG, PNG, TXT, XLS, XLSX');
                        return $this->redirectToRoute('rh_send_document');
                    }

                    if ($uploadedFile->getSize() > 10 * 1024 * 1024) { // 10MB limit
                        $this->addFlash('error', 'File size too large (max 10MB)');
                        return $this->redirectToRoute('rh_send_document');
                    }

                    // Save file temporarily
                    $uploadsDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/documents/';
                    if (!is_dir($uploadsDirectory)) {
                        mkdir($uploadsDirectory, 0777, true);
                    }

                    $filename = uniqid() . '_' . $uploadedFile->getClientOriginalName();
                    $uploadedFile->move($uploadsDirectory, $filename);

                    $attachmentPath = $uploadsDirectory . $filename;
                    $attachmentName = $uploadedFile->getClientOriginalName();
                }

                // Get all admin users
                $adminUsers = $entityManager->getRepository(User::class)->findByRole('ROLE_ADMIN');

                if (empty($adminUsers)) {
                    $this->addFlash('error', 'No administrators found');
                    return $this->redirectToRoute('rh_send_document');
                }

                // Send email to all admins
                foreach ($adminUsers as $admin) {
                    $email = (new Email())
                        ->from($this->getParameter('app.email_sender'))
                        ->replyTo($this->getUser()->getEmail())
                        ->to($admin->getEmail())
                        ->subject($subject ?: 'Document from HR Team')
                        ->html($this->renderView('emails/document_from_rh.html.twig', [
                            'rhUser' => $this->getUser(),
                            'admin' => $admin,
                            'opportunity' => $opportunity,
                            'message' => $message,
                            'subject' => $subject,
                            'hasAttachment' => $attachmentPath !== null,
                            'attachmentName' => $attachmentName
                        ]));

                    // Add attachment if exists
                    if ($attachmentPath && file_exists($attachmentPath)) {
                        $email->attachFromPath($attachmentPath, $attachmentName);
                    }

                    $mailer->send($email);
                }

                // Clean up temporary file after sending
                if ($attachmentPath && file_exists($attachmentPath)) {
                    unlink($attachmentPath);
                }

                $this->addFlash('success', 'Document sent successfully to administrator(s)!');
                return $this->redirectToRoute('rh_send_document');

            } catch (\Exception $e) {
                error_log('Send document error: ' . $e->getMessage());
                $this->addFlash('error', 'Failed to send document: ' . $e->getMessage());
                return $this->redirectToRoute('rh_send_document');
            }
        }

        // GET request - show form
        $opportunities = $entityManager->getRepository(Opportunity::class)->findBy(
            ['status' => 'approved'],
            ['createdAt' => 'DESC']
        );

        return $this->render('rh/send_document.html.twig', [
            'opportunities' => $opportunities
        ]);
    }


    
    #[Route('/rh/get-pdf-files/{id}', name: 'rh_get_pdf_files', methods: ['GET'])]
    #[IsGranted('ROLE_RH')]
    public function getPdfFiles(Request $request, Opportunity $opportunity, OpportunityFileRepository $fileRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_RH');
        
        // Get files from database
        $files = $fileRepository->findByOpportunity($opportunity);
        
        $fileData = [];
        foreach ($files as $file) {
            $fileData[] = [
                'id' => $file->getId(),
                'filename' => $file->getOriginalFilename(),
                'size' => $file->getFileSize(),
                'uploadedAt' => $file->getUploadedAt()->format('Y-m-d H:i:s'),
                'uploadedBy' => $file->getUploadedBy() ? $file->getUploadedBy()->getUsername() : 'Unknown'
            ];
        }
        
        return new JsonResponse(['success' => true, 'files' => $fileData]);
    }
    
    #[Route('/rh/download-pdf/{fileId}', name: 'rh_download_pdf', methods: ['GET'])]
    #[IsGranted('ROLE_RH')]
    public function downloadPdf(Request $request, int $fileId, OpportunityFileRepository $fileRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_RH');
        
        $file = $fileRepository->find($fileId);
        
        if (!$file) {
            throw $this->createNotFoundException('File not found');
        }
        
        // Check if user has access to this file (either RH or Admin)
        $user = $this->getUser();
        if (!$this->isGranted('ROLE_ADMIN') && $file->getUploadedBy() !== $user) {
            throw $this->createAccessDeniedException('You do not have access to this file');
        }
        
        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/pdfs/' . $file->getFilename();
        
        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('File not found on disk');
        }
        
        return $this->file($filePath, $file->getOriginalFilename());
    }
    
    #[Route('/rh/delete-pdf/{fileId}', name: 'rh_delete_pdf', methods: ['POST'])]
    public function deletePdf(Request $request, int $fileId, OpportunityFileRepository $fileRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_RH');

        $file = $fileRepository->find($fileId);

        if (!$file) {
            return new JsonResponse(['success' => false, 'error' => 'File not found']);
        }

        try {
            // Commencer une transaction
            $entityManager->beginTransaction();

            // Delete file from disk first
            $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/pdfs/' . $file->getFilename();
            if (file_exists($filePath)) {
                unlink($filePath);
                error_log("Deleted physical file: " . $file->getFilename());
            }

            // Remove from database
            $entityManager->remove($file);
            $entityManager->flush();

            // Valider la transaction
            $entityManager->commit();
            error_log("PDF file deleted successfully: " . $file->getFilename());

            return new JsonResponse(['success' => true, 'message' => 'File deleted successfully']);

        } catch (\Exception $e) {
            // Annuler la transaction en cas d'erreur
            $entityManager->rollback();
            error_log("Error deleting PDF file: " . $e->getMessage());

            return new JsonResponse(['success' => false, 'error' => 'Failed to delete file: ' . $e->getMessage()]);
        }
    }
    

    
    #[Route('/rh/test-email', name: 'rh_test_email')]
    public function testEmail(\Symfony\Component\Mailer\MailerInterface $mailer): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        
        try {
            // Create test email
            $email = (new \Symfony\Component\Mime\Email())
                ->from('benhassenilef20@gmail.com')
                ->to($user->getEmail())
                ->subject('Test Email - RH Notification')
                ->html(
                    '<h1>Test Email</h1>
                    <p>Hello ' . $user->getName() . ',</p>
                    <p>This is a test email to verify that the email functionality is working correctly.</p>
                    <p>Sent from your RH account.</p>'
                );

            // Send email
            $mailer->send($email);
            
            // Add flash message
            $this->addFlash('success', 'Test email successfully sent to ' . $user->getEmail());
            
        } catch (\Exception $e) {
            $this->addFlash('error', 'Error sending email: ' . $e->getMessage());
        }
        
        return $this->redirectToRoute('rh_dashboard');
    }

    #[Route('/rh/change-password', name: 'rh_change_password', methods: ['GET', 'POST'])]
    public function changePassword(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod('POST')) {
            $currentPassword = $request->request->get('current_password');
            $newPassword = $request->request->get('new_password');
            $confirmPassword = $request->request->get('confirm_password');

            // Verify current password
            if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
                $this->addFlash('error', 'Current password is incorrect.');
                return $this->redirectToRoute('rh_change_password');
            }

            // Check if new passwords match
            if ($newPassword !== $confirmPassword) {
                $this->addFlash('error', 'New passwords do not match.');
                return $this->redirectToRoute('rh_change_password');
            }

            // Update password
            $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
            $entityManager->flush();

            $this->addFlash('success', 'Password changed successfully!');
            return $this->redirectToRoute('rh_dashboard');
        }

        return $this->render('rh/change_password.html.twig');
    }

    #[Route('/rh/upload-file', name: 'rh_upload_file', methods: ['POST'])]
    #[IsGranted('ROLE_RH')]
    public function uploadFile(Request $request, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $uploadedFile = $request->files->get('file');
            
            if (!$uploadedFile) {
                return new JsonResponse(['success' => false, 'error' => 'No file uploaded']);
            }

            // Check for upload errors first
            if ($uploadedFile->getError() !== UPLOAD_ERR_OK) {
                return new JsonResponse(['success' => false, 'error' => 'File upload error: ' . $uploadedFile->getErrorMessage()]);
            }

            // Store file information before validation to avoid stat issues
            $originalFilename = $uploadedFile->getClientOriginalName();
            $fileSize = $uploadedFile->getSize();
            $mimeType = $uploadedFile->getMimeType();

            // Validate file type
            $allowedMimeTypes = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'image/jpeg',
                'image/jpg',
                'image/png',
                'text/plain',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            ];

            if (!in_array($mimeType, $allowedMimeTypes)) {
                return new JsonResponse(['success' => false, 'error' => 'File type not allowed: ' . $mimeType . '. Supported: PDF, DOC, DOCX, JPG, PNG, TXT, XLS, XLSX']);
            }

            // Validate file size (10MB limit)
            if ($fileSize > 10 * 1024 * 1024) {
                return new JsonResponse(['success' => false, 'error' => 'File size too large (max 10MB)']);
            }

            // Create uploads directory if it doesn't exist
            $uploadsDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/rh_files/';
            if (!is_dir($uploadsDirectory)) {
                mkdir($uploadsDirectory, 0777, true);
            }

            // Generate unique filename using stored values
            $filenameOnly = pathinfo($originalFilename, PATHINFO_FILENAME);
            $originalExtension = pathinfo($originalFilename, PATHINFO_EXTENSION);
            $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '', $filenameOnly);
            if (empty($safeFilename)) {
                $safeFilename = 'file';
            }
            $newFilename = $safeFilename . '-' . uniqid() . '.' . strtolower($originalExtension);

            // Move file to uploads directory
            $uploadedFile->move($uploadsDirectory, $newFilename);

            // Create RHFile entity to store file info using stored values
            $rhFile = new RHFile();
            $rhFile->setFilename($newFilename);
            $rhFile->setOriginalFilename($originalFilename);
            $rhFile->setFileSize($fileSize);
            $rhFile->setMimeType($mimeType);
            $rhFile->setUploadedBy($this->getUser());

            $entityManager->persist($rhFile);
            $entityManager->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'File uploaded successfully!',
                'file' => [
                    'id' => $rhFile->getId(),
                    'originalFilename' => $rhFile->getOriginalFilename(),
                    'size' => $rhFile->getFileSize(),
                    'uploadedAt' => $rhFile->getUploadedAt()->format('Y-m-d H:i:s')
                ]
            ]);

        } catch (\Exception $e) {
            error_log('File upload error: ' . $e->getMessage());
            return new JsonResponse(['success' => false, 'error' => 'Upload failed: ' . $e->getMessage()]);
        }
    }

    #[Route('/rh/get-uploaded-files', name: 'rh_get_uploaded_files', methods: ['GET'])]
    #[IsGranted('ROLE_RH')]
    public function getUploadedFiles(EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $files = $entityManager->getRepository(RHFile::class)->findBy(
                ['uploadedBy' => $this->getUser()],
                ['uploadedAt' => 'DESC']
            );

            $fileData = [];
            foreach ($files as $file) {
                $fileData[] = [
                    'id' => $file->getId(),
                    'originalFilename' => $file->getOriginalFilename(),
                    'size' => $file->getFileSize(),
                    'uploadedAt' => $file->getUploadedAt()->format('Y-m-d H:i:s'),
                    'mimeType' => $file->getMimeType()
                ];
            }

            return new JsonResponse(['success' => true, 'files' => $fileData]);

        } catch (\Exception $e) {
            error_log('Get files error: ' . $e->getMessage());
            return new JsonResponse(['success' => false, 'error' => 'Failed to load files']);
        }
    }

    #[Route('/rh/download-file/{id}', name: 'rh_download_file', methods: ['GET'])]
    #[IsGranted('ROLE_RH')]
    public function downloadFile(int $id, EntityManagerInterface $entityManager): Response
    {
        $file = $entityManager->getRepository(RHFile::class)->find($id);

        if (!$file) {
            throw $this->createNotFoundException('File not found');
        }

        // Check if user has access to this file
        if ($file->getUploadedBy() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You do not have access to this file');
        }

        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/rh_files/' . $file->getFilename();

        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('File not found on disk');
        }

        return $this->file($filePath, $file->getOriginalFilename());
    }

    #[Route('/rh/delete-file/{id}', name: 'rh_delete_file', methods: ['POST'])]
    #[IsGranted('ROLE_RH')]
    public function deleteFile(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $file = $entityManager->getRepository(RHFile::class)->find($id);

            if (!$file) {
                return new JsonResponse(['success' => false, 'error' => 'File not found']);
            }

            // Check if user has access to this file
            if ($file->getUploadedBy() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
                return new JsonResponse(['success' => false, 'error' => 'You do not have access to this file']);
            }

            // Delete file from disk
            $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/rh_files/' . $file->getFilename();
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            // Remove from database
            $entityManager->remove($file);
            $entityManager->flush();

            return new JsonResponse(['success' => true, 'message' => 'File deleted successfully']);

        } catch (\Exception $e) {
            error_log('Delete file error: ' . $e->getMessage());
            return new JsonResponse(['success' => false, 'error' => 'Failed to delete file: ' . $e->getMessage()]);
        }
    }

    #[Route('/rh/send-files', name: 'rh_send_files', methods: ['POST'])]
    #[IsGranted('ROLE_RH')]
    public function sendFiles(Request $request, EntityManagerInterface $entityManager, MailerInterface $mailer): JsonResponse
    {
        try {
            error_log('Send files request received');
            
            $fileIds = $request->request->all('fileIds');
            $teams = $request->request->all('teams');
            $message = $request->request->get('message', '');

            error_log('FileIds: ' . json_encode($fileIds));
            error_log('Teams: ' . json_encode($teams));
            error_log('Message: ' . $message);

            if (empty($fileIds)) {
                error_log('No files selected error');
                return new JsonResponse(['success' => false, 'error' => 'No files selected']);
            }

            if (empty($teams)) {
                error_log('No teams selected error');
                return new JsonResponse(['success' => false, 'error' => 'No teams selected']);
            }

            // Get selected files
            $files = $entityManager->getRepository(RHFile::class)->findBy(['id' => $fileIds]);

            if (empty($files)) {
                return new JsonResponse(['success' => false, 'error' => 'Selected files not found']);
            }

            // Verify user owns all files
            foreach ($files as $file) {
                if ($file->getUploadedBy() !== $this->getUser()) {
                    return new JsonResponse(['success' => false, 'error' => 'You do not have access to one or more selected files']);
                }
            }

            $sentCount = 0;
            $errors = [];

            // Send files to the specified email address
            $targetEmail = 'benhassenilef20@gmail.com';
            
            try {
                error_log('Creating email for: ' . $targetEmail);
                
                $email = (new Email())
                    ->from($this->getParameter('app.email_sender'))
                    ->replyTo($this->getUser()->getEmail())
                    ->to($targetEmail)
                    ->subject('📁 Files from HR Team - ' . count($files) . ' file(s)')
                    ->html($this->renderView('emails/rh_files_notification.html.twig', [
                        'sender' => $this->getUser(),
                        'files' => $files,
                        'message' => $message,
                        'teams' => $teams
                    ]));

                error_log('Attaching ' . count($files) . ' files');
                
                // Attach files
                foreach ($files as $file) {
                    $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/rh_files/' . $file->getFilename();
                    if (file_exists($filePath)) {
                        $email->attachFromPath($filePath, $file->getOriginalFilename());
                        error_log('Attached file: ' . $file->getOriginalFilename());
                    } else {
                        error_log('File not found: ' . $filePath);
                    }
                }

                error_log('Sending email...');
                $mailer->send($email);
                error_log('Email sent successfully');
                $sentCount++;

            } catch (\Exception $e) {
                $errors[] = "Failed to send to {$targetEmail}: " . $e->getMessage();
                error_log("Email send error: " . $e->getMessage());
                error_log("Email error trace: " . $e->getTraceAsString());
            }

            if ($sentCount > 0) {
                $message = "Files sent successfully to {$sentCount} recipient(s)";
                if (!empty($errors)) {
                    $message .= ". Some emails failed: " . implode(', ', $errors);
                }
                return new JsonResponse(['success' => true, 'message' => $message]);
            } else {
                return new JsonResponse(['success' => false, 'error' => 'Failed to send files: ' . implode(', ', $errors)]);
            }

        } catch (\Exception $e) {
            error_log('Send files error: ' . $e->getMessage());
            return new JsonResponse(['success' => false, 'error' => 'Failed to send files: ' . $e->getMessage()]);
        }
    }
}