<?php

namespace App\Repository;

use App\Entity\Appointment;
use App\Entity\Doctor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Appointment>
 */
class AppointmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Appointment::class);
    }

    /** @return string[] heures de début déjà prises, au format 'Y-m-d H:i' */
    public function findTakenStarts(Doctor $doctor, \DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $appointments = $this->createQueryBuilder('a')
            ->andWhere('a.doctor = :doctor')
            ->andWhere('a.appointmentDate >= :from')
            ->andWhere('a.appointmentDate < :to')
            ->andWhere('a.activeSlot IS NOT NULL') // ignore annulés et refusés
            ->setParameter('doctor', $doctor)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()
            ->getResult();

        return array_map(fn (Appointment $a) => $a->getStartAt()->format('Y-m-d H:i'), $appointments);
    }
    /** @return array<int, array{name: string, total: int|string}> */
    public function countBySpecialty(): array
    {
        return $this->createQueryBuilder('a')
            ->select('s.name AS name, COUNT(a.id) AS total')
            ->join('a.doctor', 'd')
            ->join('d.specialty', 's')
            ->groupBy('s.id')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }
}