<?php

namespace App\Security\Voter;

use App\Entity\MedicalRecord;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class MedicalRecordVoter extends Voter
{
    public const VIEW = 'RECORD_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::VIEW && $subject instanceof MedicalRecord;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        // Le propriétaire du document, ou un administrateur
        return in_array('ROLE_ADMIN', $user->getRoles(), true) || $subject->getPatient() === $user;
    }
}