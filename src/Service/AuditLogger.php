<?php

namespace App\Service;

use App\Entity\Auditlog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class AuditLogger
{
    public function __construct(
        private EntityManagerInterface $em,
        private RequestStack $requestStack,
    ) {
    }

    public function log(
        string $action,
        ?User $user = null,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $details = null,
    ): void {
        $log = new Auditlog();
        $log->setAction($action)
            ->setUser($user)
            ->setEntityType($entityType)
            ->setEntityId($entityId)
            ->setDetails($details)
            ->setIpAddress($this->requestStack->getCurrentRequest()?->getClientIp())
            ->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($log);
        $this->em->flush();
    }
}