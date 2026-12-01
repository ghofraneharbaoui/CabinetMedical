<?php

namespace App\Security\Voter;

use App\Entity\Appointment;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class AppointmentVoter extends Voter
{
    public const VIEW = 'APPOINTMENT_VIEW';
    public const CANCEL = 'APPOINTMENT_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::CANCEL], true)
            && $subject instanceof Appointment;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        // Visiteur anonyme : refusé
        if (!$user instanceof User) {
            $vote?->addReason('Vous devez être connecté.');

            return false;
        }

        // L'administrateur peut tout voir et tout annuler
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        // Un patient n'accède qu'à ses propres rendez-vous
        if ($subject->getPatient() !== $user) {
            $vote?->addReason('Ce rendez-vous ne vous appartient pas.');

            return false;
        }

        return match ($attribute) {
            self::VIEW => true,
            self::CANCEL => $this->canCancel($subject, $vote),
            default => false,
        };
    }

    /** Annulation possible uniquement si le rendez-vous est dans plus de 24 h */
    private function canCancel(Appointment $appointment, ?Vote $vote): bool
    {
        $startAt = $appointment->getStartAt();

        if ($startAt === null || $startAt <= new \DateTimeImmutable('+24 hours')) {
            $vote?->addReason("Un rendez-vous ne peut plus être annulé moins de 24 h à l'avance.");

            return false;
        }

        return true;
    }
}