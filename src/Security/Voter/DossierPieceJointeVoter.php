<?php

namespace App\Security\Voter;

use App\Entity\Dossier;
use App\Entity\DossierPieceJointe;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Droits de modification et de suppression d'une pièce jointe de dossier (RG-PJ-009, RG-PJ-010, RG-PJ-023, RG-PJ-026) :
 * lecture du dossier, droit `modification_odj`, dossier non verrouillé et statut Plat'AU non bloquant.
 *
 * @extends Voter<string, DossierPieceJointe>
 */
final class DossierPieceJointeVoter extends Voter implements ResetInterface
{
    public const string MODIFICATION = 'edit_dossier_pj';

    public const string SUPPRESSION = 'delete_dossier_pj';

    private const string GESTION_PIECES_JOINTES = 'modification_odj';

    /**
     * Décision view_doss mémorisée par jeton et par dossier : la liste des pièces jointes
     * interroge ce voter deux fois par ligne et le vote view_doss déclenche plusieurs requêtes.
     *
     * @var \WeakMap<TokenInterface, \WeakMap<Dossier, bool>>
     */
    private \WeakMap $viewDossierDecisions;

    public function __construct(private readonly AccessDecisionManagerInterface $accessDecisionManager)
    {
        $this->viewDossierDecisions = new \WeakMap();
    }

    public function reset(): void
    {
        $this->viewDossierDecisions = new \WeakMap();
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::MODIFICATION, self::SUPPRESSION], true)
            && $subject instanceof DossierPieceJointe;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $dossier = $subject->getDossier();
        $pieceJointe = $subject->getPieceJointe();

        if (null === $dossier || null === $pieceJointe) {
            return false;
        }

        if (true === $pieceJointe->getStatutEnum()?->bloqueModification()) {
            $vote?->addReason("Le statut Plat'AU de la pièce jointe interdit cette action.");

            return false;
        }

        if (true === $dossier->hasVerrou()) {
            $vote?->addReason('Le dossier est verrouillé.');

            return false;
        }

        return $this->accessDecisionManager->decide($token, [self::GESTION_PIECES_JOINTES])
            && $this->canViewDossier($token, $dossier);
    }

    private function canViewDossier(TokenInterface $token, Dossier $dossier): bool
    {
        if (!isset($this->viewDossierDecisions[$token])) {
            /** @var \WeakMap<Dossier, bool> $decisions */
            $decisions = new \WeakMap();
            $this->viewDossierDecisions[$token] = $decisions;
        }

        $decisions = $this->viewDossierDecisions[$token];
        $decisions[$dossier] ??= $this->accessDecisionManager->decide($token, [DossierVoter::LECTURE], $dossier);

        return $decisions[$dossier];
    }
}
