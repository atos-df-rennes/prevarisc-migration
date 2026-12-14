<?php

namespace App\Security\Voter\Etablissement;

use App\Constant\GenreEtablissement;
use App\Entity\Etablissement;
use App\Entity\Resources;
use App\Entity\Utilisateur;
use App\Repository\ResourcesRepository;
use App\Service\Voter\PrivilegeChecker;
use App\Service\Voter\VoterUtils;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

class EtablissementBupVoter extends EtablissementVoter
{
    /** @var Resources[]|null */
    private ?array $resources = null;

    public function __construct(private readonly ResourcesRepository $resourcesRepository, private readonly PrivilegeChecker $privilegeChecker, private readonly VoterUtils $voterUtils)
    {
    }

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return parent::supports($attribute, $subject) && parent::isSubjectGenreAllowed($subject, GenreEtablissement::BUP);
    }

    #[\Override]
    protected function voteOnAttribute($attribute, $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!parent::voteOnAttribute($attribute, $subject, $token)) {
            return false;
        }

        $resources = $this->resources ??= $this->resourcesRepository->findRessourcesSpecialiseesEtablissementBup();
        if ([] === $resources) {
            return false;
        }

        /** @var Utilisateur $user */
        $user = $token->getUser();
        /** @phpstan-ignore-next-line */
        $userPrivileges = $user->getGroupe()->getPrivileges();

        foreach ($resources as $resource) {
            $resourceName = $resource->getName();
            if (!$resourceName) {
                continue;
            }

            $parts = explode('_', $resourceName);
            if (4 !== count($parts)) {
                continue;
            }

            $useUserGroupements = (int) $parts[2];
            $useUserCommune = (int) $parts[3];

            /** @var Etablissement $subject */
            if (
                $this->privilegeChecker->has($userPrivileges, $attribute, $resource)
                && $this->voterUtils->isUserGroupementsAndCommuneAllowed($user, $subject, $useUserGroupements, $useUserCommune)
            ) {
                return true;
            }
        }

        return false;
    }
}
