<?php

namespace App\Controller;

use App\Entity\Appointment;
use App\Entity\Doctor;
use App\Entity\User;
use App\Form\AppointmentType;
use App\Security\Voter\AppointmentVoter;
use App\Service\AuditLogger;
use App\Service\SlotGenerator;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AppointmentController extends AbstractController
{
    #[Route('/patient/rendez-vous/nouveau/{id}', name: 'app_appointment_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(Doctor $doctor, Request $request, EntityManagerInterface $em, SlotGenerator $slots, AuditLogger $audit): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        try {
            $start = new \DateTimeImmutable((string) $request->query->get('slot'));
        } catch (\Exception) {
            throw $this->createNotFoundException('Créneau invalide.');
        }

        $free = array_map(
            fn (\DateTimeImmutable $s) => $s->format('Y-m-d H:i'),
            $slots->getFreeSlots($doctor, $start->setTime(0, 0))
        );
        if (!in_array($start->format('Y-m-d H:i'), $free, true)) {
            $this->addFlash('danger', 'Ce créneau n’est plus disponible.');

            return $this->redirectToRoute('app_doctor_slots', ['id' => $doctor->getId()]);
        }

        $appointment = new Appointment();
        $form = $this->createForm(AppointmentType::class, $appointment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $appointment
                ->setPatient($user)
                ->setDoctor($doctor)
                ->setAppointmentDate($start->setTime(0, 0))
                ->setStartTime($start)
                ->setEndTime($start->modify(sprintf('+%d minutes', $doctor->getSlotMinutes())))
                ->setStatus('PENDING')
                ->setActiveSlot(sprintf('%d-%s-%s', $doctor->getId(), $start->format('Y-m-d'), $start->format('Hi')));

            try {
                $em->persist($appointment);
                $em->flush();
            } catch (UniqueConstraintViolationException) {
                $this->addFlash('danger', 'Quelqu’un vient de réserver ce créneau. Choisissez-en un autre.');

                return $this->redirectToRoute('app_doctor_slots', ['id' => $doctor->getId()]);
            }

            $audit->log('APPOINTMENT_CREATE', $user, 'Appointment', $appointment->getId());
            $this->addFlash('success', 'Rendez-vous demandé : il sera confirmé par le cabinet.');

            return $this->redirectToRoute('app_appointment_show', ['id' => $appointment->getId()]);
        }

        return $this->render('appointment/new.html.twig', [
            'doctor' => $doctor,
            'start' => $start,
            'form' => $form,
        ]);
    }

    #[Route('/patient/rendez-vous/{id}', name: 'app_appointment_show', requirements: ['id' => '\d+'])]
    #[IsGranted(AppointmentVoter::VIEW, subject: 'appointment')]
    public function show(Appointment $appointment): Response
    {
        return $this->render('appointment/show.html.twig', ['appointment' => $appointment]);
    }

    #[Route('/patient/rendez-vous/{id}/annuler', name: 'app_appointment_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(AppointmentVoter::CANCEL, subject: 'appointment')]
    public function cancel(Appointment $appointment, Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        if (!$this->isCsrfTokenValid('cancel' . $appointment->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $appointment
            ->setStatus('CANCELLED')
            ->setActiveSlot(null) // libère le créneau
            ->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        /** @var User $user */
        $user = $this->getUser();
        $audit->log('APPOINTMENT_CANCEL', $user, 'Appointment', $appointment->getId());
        $this->addFlash('success', 'Rendez-vous annulé.');

        return $this->redirectToRoute('app_patient_dashboard');
    }
}