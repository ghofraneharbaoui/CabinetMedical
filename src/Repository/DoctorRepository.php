<?php

namespace App\Repository;

use App\Entity\Doctor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Doctor>
 */
class DoctorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Doctor::class);
    }
    
/** @return Doctor[] */
public function search(?string $term): array
{
    $qb = $this->createQueryBuilder('d')
        ->join('d.specialty', 's')
        ->orderBy('d.lastName', 'ASC');

    if ($term !== null && trim($term) !== '') {
        $qb->where('d.firstName LIKE :q OR d.lastName LIKE :q OR s.name LIKE :q')
            ->setParameter('q', '%' . trim($term) . '%'); // requête paramétrée : pas d'injection SQL
    }

    return $qb->getQuery()->getResult();
}

    //    /**
    //     * @return Doctor[] Returns an array of Doctor objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('d')
    //            ->andWhere('d.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('d.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Doctor
    //    {
    //        return $this->createQueryBuilder('d')
    //            ->andWhere('d.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
