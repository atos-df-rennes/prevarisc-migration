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

class EtablissementZoneVoter extends EtablissementVoter
{
    /** @var array<string, Resources[]> */
    private array $resources = [];

    public function __construct(private readonly ResourcesRepository $resourcesRepository, private readonly PrivilegeChecker $privilegeChecker, private readonly VoterUtils $voterUtils)
    {
    }

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return parent::supports($attribute, $subject)
            && parent::isSubjectGenreAllowed($subject, GenreEtablissement::ZONE);
    }

    #[\Override]
    protected function voteOnAttribute($attribute, $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!parent::voteOnAttribute($attribute, $subject, $token)) {
            return false;
        }

        /** @var Etablissement $subject */
        $classement = $subject->getLatestInformations()->getClassement();
        $key = (null === $classement ? 'absent' : 'id='.($classement->getId() ?? 'null'));
        $resources = $this->resources[$key] ??= $this->resourcesRepository->findRessourcesSpecialiseesEtablissementZone($classement);
        if ([] === $resources) {
            return false;
        }

        /** @var Utilisateur $user */
        $user = $token->getUser();
        /** @phpstan-ignore-next-line */
        $userPrivileges = $user->getGroupe()->getPrivileges();

        foreach ($resources as $resource) {
            $parts = explode('_', $resource->getName() ?? '');
            if (5 !== count($parts)) {
                continue;
            }

            if (
                $this->privilegeChecker->has($userPrivileges, $attribute, $resource)
                && $this->voterUtils->isUserGroupementsAndCommuneAllowed($user, $subject, (int) $parts[3], (int) $parts[4])
            ) {
                return true;
            }
        }

        return false;
    }
}
