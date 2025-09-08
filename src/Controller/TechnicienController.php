<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TechnicienController extends AbstractController
{
    #[Route('/technicien', name: 'technicien_home')]
    public function indexAction(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_TECHNICAL_TEAM');
        
        // Sample tasks data - Replace this with your actual task fetching logic
        $tasks = [
            [
                'title' => 'Maintenance serveur',
                'project' => 'Infrastructure IT',
                'status' => 'En cours',
                'dueDate' => new \DateTime('+3 days'),
                'priority' => 'Haute',
                'assignedBy' => 'Admin IT'
            ],
            [
                'title' => 'Mise à jour logicielle',
                'project' => 'Sécurité',
                'status' => 'En attente',
                'dueDate' => new \DateTime('+1 week'),
                'priority' => 'Moyenne',
                'assignedBy' => 'Responsable RH'
            ],
            [
                'title' => 'Configuration poste de travail',
                'project' => 'Nouveaux arrivants',
                'status' => 'Terminé',
                'dueDate' => new \DateTime('-2 days'),
                'priority' => 'Basse',
                'assignedBy' => 'Service RH'
            ]
        ];
        
        return $this->render('technicien/home.html.twig', [
            'tasks' => $tasks,
            'user' => $this->getUser()
        ]);
    }
}
