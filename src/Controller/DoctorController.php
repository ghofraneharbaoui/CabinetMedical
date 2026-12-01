<?php

namespace App\Controller;

use App\Entity\Doctor;
use App\Repository\DoctorRepository;
use App\Service\SlotGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DoctorController extends AbstractController
{
    #[Route('/doctor', name: 'app_doctor')]
    public function index(Request $request, DoctorRepository $doctorRepository): Response
    {
        $q = (string) $request->query->get('q', '');
        return $this->render('doctor/list.html.twig', [
            'doctors' => $doctorRepository->search($q),
            'q' => $q,
        ]);
    }

    #[Route('/doctor/{id}/slots', name: 'app_doctor_slots', requirements: ['id' => '\d+'])]
    public function slots(Doctor $doctor, Request $request, SlotGenerator $generator): Response
    {
        try {
            $date = new \DateTimeImmutable($request->query->get('date', 'today'));
        } catch (\Exception) {
            $date = new \DateTimeImmutable('today');
        }

        return $this->render('doctor/slots.html.twig', [
            'doctor' => $doctor,
            'date' => $date,
            'slots' => $generator->getFreeSlots($doctor, $date),
        ]);
    }
    
}