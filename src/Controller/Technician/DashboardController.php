<?php

namespace App\Controller\Technician;

use App\Entity\TechnicianFile;
use App\Entity\Opportunity;
use App\Entity\User;
use App\Repository\OpportunityRepository;
use App\Repository\TechnicianFileRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/technician')]
#[IsGranted('ROLE_TECHNICAL_TEAM')]
class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'technician_dashboard')]
    public function index(OpportunityRepository $opportunityRepo, TechnicianFileRepository $fileRepo): Response
    {
        $user = $this->getUser();
        
        // Get opportunities assigned to this technician
        $assignedOpportunities = $opportunityRepo->findBy(['assignedTechnician' => $user]);
        
        // Get opportunities notified to technicians but not yet assigned
        $notifiedOpportunities = $opportunityRepo->findBy(['notifiedToTechnician' => true, 'assignedTechnician' => null]);
        
        return $this->render('technician/dashboard/index.html.twig', [
            'assignedOpportunities' => $assignedOpportunities,
            'notifiedOpportunities' => $notifiedOpportunities,
            'files' => $fileRepo->findBy(['uploadedBy' => $user], ['uploadedAt' => 'DESC']),
        ]);
    }

    #[Route('/file/upload/{id}', name: 'technician_file_upload', methods: ['POST'])]
    public function uploadFile(Request $request, Opportunity $opportunity, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->json(['error' => 'Not authenticated'], 403);
        }

        $file = $request->files->get('file');
        if (!$file) {
            return $this->json(['error' => 'No file uploaded'], 400);
        }

        $technicianFile = new TechnicianFile();
        $technicianFile->setFile($file);
        $technicianFile->setOpportunity($opportunity);
        $technicianFile->setUploadedBy($user);
        $technicianFile->setDecision($request->request->get('decision', 'pending'));

        $entityManager->persist($technicianFile);
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'file' => [
                'id' => $technicianFile->getId(),
                'originalName' => $technicianFile->getOriginalName(),
                'decision' => $technicianFile->getDecision(),
                'uploadedAt' => $technicianFile->getUploadedAt()->format('Y-m-d H:i:s'),
            ]
        ]);
    }

    #[Route('/file/download/{id}', name: 'technician_file_download', methods: ['GET'])]
    public function downloadFile(TechnicianFile $file): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $filePath = $projectDir . '/public/uploads/technician_files/' . $file->getFilename();

        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('The file does not exist');
        }

        $response = new Response();
        $response->headers->set('Cache-Control', 'private');
        $response->headers->set('Content-Type', $file->getMimeType());
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $file->getOriginalName()
        ));
        $response->setContent(file_get_contents($filePath));

        return $response;
    }

    #[Route('/profile', name: 'technician_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, OpportunityRepository $opportunityRepository, TechnicianFileRepository $fileRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod('POST')) {
            $name = $request->request->get('profile_name');
            $email = $request->request->get('profile_email');
            
            if ($name !== null) {
                $user->setName($name);
            }
            
            if ($email !== null && $email !== $user->getEmail()) {
                // Check if email is already taken by another user
                $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
                if ($existingUser && $existingUser->getId() !== $user->getId()) {
                    $this->addFlash('error', 'This email is already taken by another user.');
                } else {
                    $user->setEmail($email);
                }
            }
            
            $entityManager->flush();
            $this->addFlash('success', 'Profile updated successfully!');
            return $this->redirectToRoute('technician_profile');
        }
        
        $opportunitiesCount = $opportunityRepository->count(['assignedTechnician' => $user]);
        $filesCount = $fileRepository->count(['uploadedBy' => $user]);
        $pendingCount = $fileRepository->count(['uploadedBy' => $user, 'decision' => 'pending']);
        $completedCount = $fileRepository->count(['uploadedBy' => $user, 'decision' => ['approved', 'rejected']]);

        return $this->render('technician/profile/index.html.twig', [
            'files_count' => $filesCount,
            'opportunities_count' => $opportunitiesCount,
            'pending_count' => $pendingCount,
            'completed_count' => $completedCount
        ]);
    }
}
