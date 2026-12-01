<?php

namespace App\Controller\Admin;

use App\Repository\AppointmentRepository;
use App\Repository\DoctorRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/admin/dashboard', name: 'app_admin_dashboard')]
    public function index(AppointmentRepository $appointments, DoctorRepository $doctors, UserRepository $users): Response
    {
        return $this->render('admin/dashboard/index.html.twig', [
            'today' => $appointments->count(['appointmentDate' => new \DateTimeImmutable('today')]),
            'total' => $appointments->count([]),
            'pending' => $appointments->count(['status' => 'PENDING']),
            'doctors' => $doctors->count([]),
            'accounts' => $users->count([]),
            'bySpecialty' => $appointments->countBySpecialty(),
        ]);
    }
}