<?php

namespace App\Controller\Patient;

use App\Repository\AppointmentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/patient/dashboard', name: 'app_patient_dashboard')]
    public function index(AppointmentRepository $repo): Response
    {
        $appointments = $repo->findBy(
            ['patient' => $this->getUser()],
            ['appointmentDate' => 'DESC', 'startTime' => 'DESC']
        );

        return $this->render('patient/dashboard/index.html.twig', [
            'appointments' => $appointments,
        ]);
    }
}