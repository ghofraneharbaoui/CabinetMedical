<?php

namespace App\Service;

use App\Entity\Doctor;
use App\Repository\AppointmentRepository;

class SlotGenerator
{
    public function __construct(private AppointmentRepository $appointmentRepository)
    {
    }

    /** @return \DateTimeImmutable[] créneaux libres du médecin pour la date donnée */
    public function getFreeSlots(Doctor $doctor, \DateTimeImmutable $date): array
    {
        $minutes = $doctor->getSlotMinutes();
        $workStart = $doctor->getConsultationStartTime();
        $workEnd = $doctor->getConsultationEndTime();

        if ($minutes === null || $minutes <= 0 || $workStart === null || $workEnd === null) {
            return [];
        }

        $start = $date->setTime((int) $workStart->format('H'), (int) $workStart->format('i'));
        $end = $date->setTime((int) $workEnd->format('H'), (int) $workEnd->format('i'));
        $step = new \DateInterval('PT' . $minutes . 'M');

        $dayStart = $date->setTime(0, 0);
        $taken = $this->appointmentRepository->findTakenStarts(
            $doctor,
            $dayStart,
            $dayStart->modify('+1 day')
        );

        $now = new \DateTimeImmutable();
        $slots = [];

        for ($t = $start; $t->add($step) <= $end; $t = $t->add($step)) {
            if ($t <= $now) {
                continue;
            }
            if (in_array($t->format('Y-m-d H:i'), $taken, true)) {
                continue;
            }
            $slots[] = $t;
        }

        return $slots;
    }
}