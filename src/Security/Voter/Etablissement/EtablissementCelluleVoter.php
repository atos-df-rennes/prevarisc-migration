<?php

namespace App\Security\Voter\Etablissement;

use App\Constant\GenreEtablissement;
use App\Entity\Etablissement;
use App\Entity\Resources;
use App\Repository\ResourcesRepository;
use App\Service\Voter\PrivilegeChecker;
use App\Service\Voter\VoterUtils;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

class EtablissementCelluleVoter extends EtablissementVoter
{
    /** @var array<string, Resources[]> */
    private array $resources = [];

    public function __construct(
        private readonly ResourcesRepository $resourcesRepository,
        private readonly PrivilegeChecker $privilegeChecker,
        private readonly VoterUtils $voterUtils,
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
    ) {
    }

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return parent::supports($attribute, $subject)
            && parent::isSubjectGenreAllowed($subject, GenreEtablissement::CELLULE);
    }

    #[\Override]
    protected function voteOnAttribute($attribute, $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!parent::voteOnAttribute($attribute, $subject, $token)) {
            return false;
        }

        /** @var Etablissement $subject */
        $typeActivite = $subject->getLatestInformations()->getTypeActivite();
        $categorie = $subject->getCategorieEffective();
        $key = (null === $typeActivite ? 'absent' : 'id='.($typeActivite->getId() ?? 'null')).':'.(null === $categorie ? 'absent' : 'id='.($categorie->getId() ?? 'null'));
        $resources = $this->resources[$key] ??= $this->resourcesRepository->findRessourcesSpecialiseesEtablissementCellule($typeActivite, $categorie);
        if ([] === $resources) {
            return false;
        }

        /** @var \Doctrine\Common\Collections\Collection<int, \App\Entity\Privileges> $userPrivileges */
        /** @phpstan-ignore-next-line */
        $userPrivileges = $token->getUser()->getGroupe()->getPrivileges();

        foreach ($resources as $resource) {
            $parts = explode('_', $resource->getName() ?? '');
            if (4 !== count($parts)) {
                continue;
            }

            $typesActivites = array_map(intval(...), explode('-', $parts[2]));
            $categories = array_map(intval(...), explode('-', $parts[3]));

            if ($this->privilegeChecker->has($userPrivileges, $attribute, $resource)
                && $this->voterUtils->isTypeActiviteAndCategorieAllowed($subject, $typesActivites, $categories)
            ) {
                $parent = $subject->getParentActif();
                if (null === $parent) {
                    return true;
                }

                $parentGenre = $parent->getLatestInformationsOrNull()?->getGenre()?->getId();

                return in_array($parentGenre, [GenreEtablissement::ERP, GenreEtablissement::IGH], true)
                    && $this->accessDecisionManager->decide($token, [$attribute], $parent);
            }
        }

        return false;
    }
}
