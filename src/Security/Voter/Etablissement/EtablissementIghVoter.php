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

class EtablissementIghVoter extends EtablissementVoter
{
    /** @var array<string, Resources[]> */
    private array $resources = [];

    public function __construct(private readonly ResourcesRepository $resourcesRepository, private readonly PrivilegeChecker $privilegeChecker, private readonly VoterUtils $voterUtils)
    {
    }

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return parent::supports($attribute, $subject) && parent::isSubjectGenreAllowed($subject, GenreEtablissement::IGH);
    }

    #[\Override]
    protected function voteOnAttribute($attribute, $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!parent::voteOnAttribute($attribute, $subject, $token)) {
            return false;
        }

        /** @var Etablissement $subject */
        $classe = $subject->getLatestInformations()->getClasse();
        $key = (null === $classe ? 'absent' : 'id='.($classe->getId() ?? 'null'));
        $resources = $this->resources[$key] ??= $this->resourcesRepository->findRessourcesSpecialiseesEtablissementIgh($classe);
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
            if (6 !== count($parts)) {
                continue;
            }

            $useUserCommissions = (int) $parts[3];
            $useUserGroupements = (int) $parts[4];
            $useUserCommune = (int) $parts[5];

            if (
                $this->privilegeChecker->has($userPrivileges, $attribute, $resource)
                && $this->voterUtils->isUserGroupementsAndCommuneAllowed($user, $subject, $useUserGroupements, $useUserCommune)
                && $this->voterUtils->isUserCommissionsAllowed($user, $subject, $useUserCommissions)
            ) {
                return true;
            }
        }

        return false;
    }
}
