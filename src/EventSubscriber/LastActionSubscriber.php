<?php

namespace App\EventSubscriber;

use App\Entity\Utilisateur;
use App\Service\LastActionUpdater;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

/**
 * Met à jour la date de dernière action de l'utilisateur connecté.
 *
 * L'utilisateur est récupéré avant la fermeture de la session sur kernel.response.
 * Note : kernel.terminate s'exécute APRÈS l'envoi de la réponse HTTP. Lors d'un
 * logout, le token Symfony est invalidé avant cet événement ; c'est pourquoi la
 * mise à jour au logout est prise en charge directement par LogoutHandler (via
 * $token->getUser(), encore disponible à ce stade).
 */
final class LastActionSubscriber
{
    private ?Utilisateur $utilisateur = null;

    public function __construct(private readonly Security $security, private readonly LastActionUpdater $lastActionUpdater)
    {
    }

    #[AsEventListener(event: 'kernel.response')]
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $utilisateur = $this->security->getUser();
        $this->utilisateur = $utilisateur instanceof Utilisateur ? $utilisateur : null;
    }

    #[AsEventListener(event: 'kernel.terminate')]
    public function onKernelTerminate(TerminateEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $utilisateur = $this->utilisateur;
        $this->utilisateur = null;

        if (!$utilisateur instanceof Utilisateur) {
            return;
        }

        $this->lastActionUpdater->update($utilisateur);
    }
}
