<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\AuditLogger;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class AuditSubscriber implements EventSubscriberInterface
{
    public function __construct(private AuditLogger $auditLogger)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            LoginFailureEvent::class => 'onLoginFailure',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();

        if ($user instanceof User) {
            $this->auditLogger->log('LOGIN_SUCCESS', $user, 'User', $user->getId());
        }
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $request = $event->getRequest();

        // On note l'adresse e-mail saisie, JAMAIS le mot de passe.
        $email = (string) ($request->request->get('email') ?? $request->request->get('_username') ?? '');
        $email = mb_substr($email, 0, 180);

        $action = $event->getException() instanceof TooManyLoginAttemptsAuthenticationException
            ? 'LOGIN_BLOCKED'
            : 'LOGIN_FAILURE';

        $this->auditLogger->log($action, null, null, null, 'E-mail saisi : ' . $email);
    }
}