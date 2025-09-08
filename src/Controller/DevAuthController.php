<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\UserRepository;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class DevAuthController extends AbstractController
{
    #[Route("/dev/login-as-rh", name: "dev_login_as_rh")]
    public function loginAsRh(UserRepository $userRepository, TokenStorageInterface $tokenStorage): Response
    {
        // Find RH user
        $rhUser = $userRepository->findOneBy(['email' => 'rh@gmail.com']);
        
        if (!$rhUser) {
            return new Response('RH user not found', 404);
        }
        
        // Create authentication token
        $token = new UsernamePasswordToken($rhUser, 'main', $rhUser->getRoles());
        $tokenStorage->setToken($token);
        
        // Redirect to RH dashboard
        return $this->redirectToRoute('rh_dashboard');
    }
}
