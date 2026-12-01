<?php

namespace App\Controller\Patient;

use App\Entity\User;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\Builder\Builder;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TwoFactorController extends AbstractController
{
    #[Route('/patient/securite', name: 'app_2fa_setup', methods: ['GET', 'POST'])]
    public function setup(Request $request, TotpAuthenticatorInterface $totp, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $session = $request->getSession();

        if ($user->isTotpAuthenticationEnabled()) {
            return $this->render('profile/2fa_setup.html.twig', ['enabled' => true, 'qr' => null, 'secret' => null]);
        }

        $secret = $session->get('2fa_pending_secret');
        if (!$secret) {
            $secret = $totp->generateSecret();
            $session->set('2fa_pending_secret', $secret);
        }

        // Copie non gérée par Doctrine : le secret n'est enregistré qu'après vérification du code
        $tmp = clone $user;
        $tmp->setTotpSecret($secret);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('2fa_enable', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }
            if ($totp->checkCode($tmp, trim((string) $request->request->get('code')))) {
                $user->setTotpSecret($secret);
                $em->flush();
                $session->remove('2fa_pending_secret');
                $audit->log('2FA_ENABLED', $user, 'User', $user->getId());
                $this->addFlash('success', 'Authentification à deux facteurs activée.');

                return $this->redirectToRoute('app_patient_dashboard');
            }
            $this->addFlash('danger', 'Code incorrect, réessayez.');
        }

        $qr = (new Builder(data: $totp->getQRContent($tmp), size: 240, margin: 10))->build()->getDataUri();

        return $this->render('profile/2fa_setup.html.twig', ['enabled' => false, 'qr' => $qr, 'secret' => $secret]);
    }

    #[Route('/patient/securite/desactiver', name: 'app_2fa_disable', methods: ['POST'])]
    public function disable(Request $request, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        if (!$this->isCsrfTokenValid('2fa_disable', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $user */
        $user = $this->getUser();
        $user->setTotpSecret(null);
        $em->flush();
        $audit->log('2FA_DISABLED', $user, 'User', $user->getId());
        $this->addFlash('success', '2FA désactivée.');

        return $this->redirectToRoute('app_2fa_setup');
    }
}