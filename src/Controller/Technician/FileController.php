<?php

namespace App\Controller\Technician;

use App\Entity\TechnicianFile;
use App\Form\TechnicianFileType;
use App\Repository\TechnicianFileRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class FileController extends AbstractController
{
    private EntityManagerInterface $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    #[Route('/technician/files', name: 'technician_files_index')]
    public function index(TechnicianFileRepository $fileRepo): Response
    {
        $files = $fileRepo->findBy(['uploadedBy' => $this->getUser()], ['uploadedAt' => 'DESC']);
        
        return $this->render('technician/file/index.html.twig', [
            'files' => $files,
        ]);
    }

    #[Route('/technician/files/upload/{opportunityId}', name: 'technician_file_upload')]
    public function upload(int $opportunityId, Request $request): Response
    {
        $file = new TechnicianFile();
        $form = $this->createForm(TechnicianFileType::class, $file);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $uploadedFile */
            $uploadedFile = $form->get('file')->getData();
            
            if ($uploadedFile) {
                $newFilename = uniqid().'.'.$uploadedFile->guessExtension();
                
                try {
                    $uploadedFile->move(
                        $this->getParameter('technician_files_directory'),
                        $newFilename
                    );
                    
                    $file->setFilename($newFilename);
                    $file->setOriginalName($uploadedFile->getClientOriginalName());
                    $file->setMimeType($uploadedFile->getMimeType());
                    $file->setFileSize($uploadedFile->getSize());
                    $file->setUploadedBy($this->getUser());
                    $file->setOpportunityId($opportunityId);
                    
                    $this->em->persist($file);
                    $this->em->flush();
                    
                    $this->addFlash('success', 'Fichier téléversé avec succès.');
                    return $this->redirectToRoute('technician_files_index');
                    
                } catch (FileException $e) {
                    $this->addFlash('error', 'Une erreur est survenue lors du téléchargement du fichier.');
                }
            }
        }

        return $this->render('technician/file/upload.html.twig', [
            'form' => $form->createView(),
            'opportunityId' => $opportunityId,
        ]);
    }

    #[Route('/technician/files/download/{id}', name: 'technician_file_download')]
    public function download(TechnicianFile $file): Response
    {
        // Vérifier que l'utilisateur a le droit de télécharger ce fichier
        if ($file->getUploadedBy() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Accès refusé.');
        }

        $filePath = $this->getParameter('technician_files_directory').'/'.$file->getFilename();
        
        return $this->file($filePath, $file->getOriginalName());
    }

    #[Route('/technician/files/delete/{id}', name: 'technician_file_delete', methods: ['POST'])]
    public function delete(TechnicianFile $file): Response
    {
        if ($file->getUploadedBy() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Accès refusé.');
        }

        $filePath = $this->getParameter('technician_files_directory').'/'.$file->getFilename();
        
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        $this->em->remove($file);
        $this->em->flush();
        
        $this->addFlash('success', 'Fichier supprimé avec succès.');
        return $this->redirectToRoute('technician_files_index');
    }
}
