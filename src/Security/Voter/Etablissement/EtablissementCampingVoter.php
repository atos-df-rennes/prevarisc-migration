<?php

namespace App\Security\Voter\Etablissement;

use App\Constant\GenreEtablissement;
use App\Entity\Etablissement;
use App\Entity\Utilisateur;
use App\Repository\PrivilegesRepository;
use App\Repository\ResourcesRepository;
use App\Service\Voter\VoterUtils;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

final class EtablissementCampingVoter extends EtablissementVoter
{
    public function __construct(private readonly ResourcesRepository $resourcesRepository, private readonly PrivilegesRepository $privilegesRepository, private readonly LoggerInterface $logger, private readonly VoterUtils $voterUtils)
    {
    }

    #[\Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        if (!parent::supports($attribute, $subject)) {
            return false;
        }

        return parent::isSubjectGenreAllowed($subject, GenreEtablissement::CAMPING);
    }

    #[\Override]
    protected function voteOnAttribute($attribute, $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (!parent::voteOnAttribute($attribute, $subject, $token)) {
            return false;
        }

        /** @var Etablissement $subject */
        $resources = $this->resourcesRepository->findRessourcesSpecialiseesEtablissementCamping();
        if ([] === $resources) {
            $this->logger->warning("Aucune règle trouvée pour les campings. Il est recommandé d'en ajouter une.");

            return false;
        }

        /** @var Utilisateur $user */
        $user = $token->getUser();
        /** @phpstan-ignore-next-line */
        $userPrivileges = $user->getGroupe()->getPrivileges();

        foreach ($resources as $resource) {
            $parts = explode('_', $resource->getName() ?? '');
            if (4 !== count($parts)) {
                continue;
            }

            $privilege = $this->privilegesRepository->findOneBy(['name' => $attribute, 'resource' => $resource]);
            if (
                $privilege
                && $userPrivileges->contains($privilege)
                && $this->voterUtils->isUserGroupementsAndCommuneAllowed($user, $subject, (int) $parts[2], (int) $parts[3])
            ) {
                return true;
            }
        }

        return false;
    }
}
