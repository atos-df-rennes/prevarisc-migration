<?php

namespace App\Security\Voter\Etablissement;

use App\Constant\GenreEtablissement;
use App\Entity\Etablissement;
use App\Entity\Groupe;
use App\Entity\Resources;
use App\Entity\Utilisateur;
use App\Repository\ResourcesRepository;
use App\Service\Voter\EtablissementCollectionAccessChecker;
use App\Service\Voter\PrivilegeChecker;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

class EtablissementSiteVoter extends EtablissementVoter
{
    /** @var Resources[]|null */
    private ?array $resources = null;

    public function __construct(private readonly EtablissementCollectionAccessChecker $collectionAccessChecker, private readonly ResourcesRepository $resourcesRepository, private readonly PrivilegeChecker $privilegeChecker)
    {
    }

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return parent::supports($attribute, $subject)
            && parent::isSubjectGenreAllowed($subject, GenreEtablissement::SITE);
    }

    /**
     * L'accès à un site est accordé si l'accès à au moins un de ses fils est accordé.
     * Un site peut avoir des fils de différents genres (ERP, IGH, Habitation, etc.).
     * Si le site est vide, l'accès est accordé si l'utilisateur a au moins une ressource établissement.
     *
     * En modification, le privilège 'add_etablissement' accorde l'accès à tout site (vide ou non),
     * aligné sur le comportement legacy (ACL.php:275 — ressource editsite + privilège add_etablissement).
     */
    #[\Override]
    protected function voteOnAttribute($attribute, $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!parent::voteOnAttribute($attribute, $subject, $token)) {
            return false;
        }

        // Legacy : le privilège 'add_etablissement' accorde l'accès en modification à tout site
        if (self::MODIFICATION === $attribute && $this->userHasAddEtablissementPrivilege($token)) {
            return true;
        }

        /** @var Etablissement $subject */
        $etablissementsFils = $subject->getFils()->getValues();

        // Early return : Si le Site est vide, vérifier si l'utilisateur a au moins une ressource établissement
        if (0 === count($etablissementsFils)) {
            /** @var Utilisateur $user */
            $user = $token->getUser();

            return $this->userHasAnyEtablissementResource($user, $attribute);
        }

        // Site avec fils : Vérifier l'accès à au moins un fils
        return $this->collectionAccessChecker->hasAtLeastOneAccessible($etablissementsFils, $attribute, $token);
    }

    /**
     * Vérifie si l'utilisateur possède le privilège 'add_etablissement'.
     * Miroir du comportement legacy ACL.php:275 qui accorde l'édition d'un site à tout utilisateur
     * disposant de ce privilège, que le site soit vide ou non.
     */
    private function userHasAddEtablissementPrivilege(TokenInterface $token): bool
    {
        /** @var Utilisateur $user */
        $user = $token->getUser();
        $groupe = $user->getGroupe();
        if (null === $groupe) {
            return false;
        }

        return $this->privilegeChecker->hasNamed($groupe->getPrivileges(), self::CREATE);
    }

    /**
     * Vérifie si l'utilisateur a au moins une ressource permettant de gérer des établissements.
     * Utilisé pour permettre l'accès aux Sites vides afin de pouvoir y ajouter des fils.
     */
    private function userHasAnyEtablissementResource(Utilisateur $user, string $attribute): bool
    {
        $groupe = $user->getGroupe();
        if (!$groupe instanceof Groupe) {
            return false;
        }

        $userPrivileges = $groupe->getPrivileges();
        $allEtablissementResources = $this->resources ??= $this->resourcesRepository->findRessourcesSpecialiseesEtablissement();

        foreach ($allEtablissementResources as $resource) {
            if ($this->privilegeChecker->has($userPrivileges, $attribute, $resource)) {
                return true; // L'utilisateur a au moins une ressource établissement
            }
        }

        return false;
    }
}
