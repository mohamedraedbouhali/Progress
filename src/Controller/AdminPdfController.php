<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Annotation\Route;
use App\Entity\OpportunityFile;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AdminPdfController extends AbstractController
{
    #[Route('/admin/download-pdf/{id}', name: 'admin_download_pdf', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function downloadPdf(int $id, EntityManagerInterface $entityManager): Response
    {
        // Find the file record
        $opportunityFile = $entityManager->getRepository(OpportunityFile::class)->find($id);
        
        if (!$opportunityFile) {
            throw $this->createNotFoundException('File not found');
        }
        
        // Build the file path
        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/opportunities/' . $opportunityFile->getFilename();
        
        // Check if file exists on disk
        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('File not found on disk');
        }
        
        // Log the download
        error_log('Admin downloading PDF: ' . $opportunityFile->getOriginalFilename() . ' (ID: ' . $id . ')');
        
        // Create response with file
        $response = new BinaryFileResponse($filePath);
        
        // Set headers for download
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $opportunityFile->getOriginalFilename()
        );
        
        return $response;
    }
    
    #[Route('/admin/view-pdf/{id}', name: 'admin_view_pdf', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function viewPdf(int $id, EntityManagerInterface $entityManager): Response
    {
        // Find the file record
        $opportunityFile = $entityManager->getRepository(OpportunityFile::class)->find($id);
        
        if (!$opportunityFile) {
            throw $this->createNotFoundException('File not found');
        }
        
        // Build the file path
        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/pdfs/' . $opportunityFile->getFilename();
        
        // Check if file exists on disk
        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('File not found on disk');
        }
        
        // Log the view
        error_log('Admin viewing PDF: ' . $opportunityFile->getOriginalFilename() . ' (ID: ' . $id . ')');
        
        // Create response with file for inline viewing
        $response = new BinaryFileResponse($filePath);
        
        // Set headers for inline viewing
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_INLINE,
            $opportunityFile->getOriginalFilename()
        );
        
        return $response;
    }
}
