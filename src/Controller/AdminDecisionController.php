<?php

namespace App\Controller;

use App\Entity\Opportunity;
use App\Entity\Notification;
use App\Entity\User;
use App\Repository\OpportunityRepository;
use App\Repository\NotificationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[IsGranted('ROLE_ADMIN')]
class AdminDecisionController extends AbstractController
{
    #[Route('/admin/update-opportunity-decision', name: 'admin_update_opportunity_decision', methods: ['POST'])]
    public function updateOpportunityDecision(
        Request $request,
        OpportunityRepository $opportunityRepository,
        NotificationRepository $notificationRepository,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        
        $opportunityId = $data['opportunityId'] ?? null;
        $decision = $data['decision'] ?? null;
        
        if (!$opportunityId || !$decision) {
            return new JsonResponse(['success' => false, 'message' => 'Missing required data'], 400);
        }
        
        $opportunity = $opportunityRepository->find($opportunityId);
        if (!$opportunity) {
            return new JsonResponse(['success' => false, 'message' => 'Opportunity not found'], 404);
        }
        
        // Update opportunity status with emoji prefix
        $formattedDecision = $decision;
        if ($decision === 'approved') {
            $formattedDecision = '✅ Approved';
        } elseif ($decision === 'rejected') {
            $formattedDecision = '❌ Rejected';
        } elseif ($decision === 'pending') {
            $formattedDecision = '⏳ Pending';
        } elseif ($decision === 'under_review') {
            $formattedDecision = '🔍 Under Review';
        }
        
        $opportunity->setStatus($formattedDecision);
        $entityManager->persist($opportunity);
        
        // Create notification for RH users
        $rhUsers = $userRepository->findByRole('ROLE_RH');
        
        foreach ($rhUsers as $rhUser) {
            $notification = new Notification();
            $notification->setMessage("Admin has made a decision on opportunity '{$opportunity->getName()}': " . ucfirst($decision));
            $notification->setType('decision');
            $notification->setRecipient($rhUser);
            $notification->setOpportunity($opportunity);
            $notification->setIsRead(false);
            
            $notificationRepository->save($notification);
        }
        
        // Send email notification to RH users when opportunity is approved (exclude admin)
        if ($decision === 'approved') {
            $currentAdminEmail = $this->getUser()->getEmail();
            foreach ($rhUsers as $rhUser) {
                // Skip sending email to the admin who approved the opportunity
                if ($rhUser->getEmail() === $currentAdminEmail) {
                    continue;
                }

                try {
                    $email = (new Email())
                        ->from($this->getParameter('app.email_sender')) // Email envoyé depuis l'adresse système
                        ->replyTo($this->getParameter('app.admin_email')) // Admin as reply-to
                        ->to($rhUser->getEmail()) // Email envoyé VERS le RH
                        ->subject('✅ Opportunity Approved - ' . $opportunity->getName())
                        ->html($this->renderView('emails/opportunity_approved_notification.html.twig', [
                            'rhUser' => $rhUser,
                            'opportunity' => $opportunity,
                            'admin' => $this->getUser(),
                            'approvalDate' => new \DateTime()
                        ]));

                    $mailer->send($email);
                } catch (\Exception $e) {
                    // Log error but don't stop the process
                    error_log('Email error: ' . $e->getMessage());
                }
            }
        }
        
        $entityManager->flush();
        
        return new JsonResponse([
            'success' => true,
            'message' => 'Decision updated successfully',
            'opportunity' => [
                'id' => $opportunity->getId(),
                'name' => $opportunity->getName(),
                'status' => $opportunity->getStatus()
            ]
        ]);
    }
}