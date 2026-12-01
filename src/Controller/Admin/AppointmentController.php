<?php

namespace App\Controller\Admin;

use App\Entity\Appointment;
use App\Entity\User;
use App\Repository\AppointmentRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AppointmentController extends AbstractController
{
    private const STATUSES = ['PENDING', 'CONFIRMED', 'COMPLETED', 'CANCELLED', 'REFUSED'];

    #[Route('/admin/appointment', name: 'app_admin_appointment')]
    public function index(Request $request, AppointmentRepository $repo): Response
    {
        $status = (string) $request->query->get('status', '');
        $criteria = in_array($status, self::STATUSES, true) ? ['status' => $status] : [];

        return $this->render('admin/appointment/index.html.twig', [
            'appointments' => $repo->findBy($criteria, ['appointmentDate' => 'DESC', 'startTime' => 'DESC']),
            'statuses' => self::STATUSES,
            'current' => $status,
        ]);
    }

    #[Route('/admin/appointment/{id}/status', name: 'app_admin_appointment_status', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function status(Appointment $appointment, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        if (!$this->isCsrfTokenValid('status' . $appointment->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $new = (string) $request->request->get('status');
        if (!in_array($new, self::STATUSES, true)) {
            throw $this->createAccessDeniedException('Statut invalide.');
        }

        $appointment->setStatus($new)->setUpdatedAt(new \DateTimeImmutable());
        if (in_array($new, ['CANCELLED', 'REFUSED'], true)) {
            $appointment->setActiveSlot(null); // libère le créneau
        }
        $em->flush();

        /** @var User $admin */
        $admin = $this->getUser();
        $audit->log('APPOINTMENT_STATUS', $admin, 'Appointment', $appointment->getId(), 'Nouveau statut : ' . $new);
        $this->addFlash('success', 'Statut mis à jour.');

        return $this->redirectToRoute('app_admin_appointment');
    }
}