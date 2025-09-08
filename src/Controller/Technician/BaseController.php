<?php

namespace App\Controller\Technician;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_TECHNICAL_TEAM')]
class BaseController extends AbstractController
{
    protected function renderTechnician(string $view, array $parameters = [], Response $response = null): Response
    {
        // Variables globales pour tous les templates techniciens
        $parameters = array_merge($parameters, [
            'current_route' => $this->get('router')->match(
                $this->get('request_stack')->getCurrentRequest()->getPathInfo()
            )['_route'] ?? 'technician_dashboard',
            'app_name' => 'Espace Technicien',
        ]);

        return $this->render($view, $parameters, $response);
    }
}
