<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PatientController extends AbstractController
{
    #[Route('/admin/patient', name: 'app_admin_patient')]
    public function index(UserRepository $repo): Response
    {
        return $this->render('admin/patient/index.html.twig', [
            'users' => $repo->findBy([], ['lastName' => 'ASC']),
        ]);
    }

    #[Route('/admin/patient/{id}/toggle', name: 'app_admin_patient_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggle(User $target, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        if (!$this->isCsrfTokenValid('toggle' . $target->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        if (in_array('ROLE_ADMIN', $target->getRoles(), true)) {
            $this->addFlash('danger', 'Un administrateur ne peut pas être bloqué.');

            return $this->redirectToRoute('app_admin_patient');
        }

        $target->setActive(!$target->isActive());
        $em->flush();

        /** @var User $admin */
        $admin = $this->getUser();
        $audit->log($target->isActive() ? 'USER_UNBLOCK' : 'USER_BLOCK', $admin, 'User', $target->getId());
        $this->addFlash('success', $target->isActive() ? 'Compte débloqué.' : 'Compte bloqué.');

        return $this->redirectToRoute('app_admin_patient');
    }
}