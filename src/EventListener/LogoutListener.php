<?php

namespace App\EventListener;

use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;

class LogoutListener implements EventSubscriberInterface
{
    private EntityManagerInterface $entityManager;
    private NotificationRepository $notificationRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        NotificationRepository $notificationRepository
    ) {
        $this->entityManager = $entityManager;
        $this->notificationRepository = $notificationRepository;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LogoutEvent::class => 'onLogout',
        ];
    }

    public function onLogout(LogoutEvent $event): void
    {
        $token = $event->getToken();
        $user = $token ? $token->getUser() : null;
        
        if ($user) {
            // Supprimer toutes les notifications de l'utilisateur
            $notifications = $this->notificationRepository->findBy(['recipient' => $user]);
            
            foreach ($notifications as $notification) {
                $this->entityManager->remove($notification);
            }
            
            $this->entityManager->flush();
        }
    }
}