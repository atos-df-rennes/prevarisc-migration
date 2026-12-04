<?php

namespace App\Service\RessourcesSpecialisees;

use App\Repository\EtablissementActiviteRepository;

/**
 * @phpstan-import-type FormData from RessourcesSpecialiseesEtablissementTextGenerator
 */
class RessourcesSpecialiseesTypesActivitesResolver
{
    public function __construct(private readonly EtablissementActiviteRepository $repository)
    {
    }

    /**
     * @param FormData $data
     *
     * @return FormData
     */
    public function resolve(array $data): array
    {
        unset($data['typesActivitesExclus']);
        if (!in_array((int) $data['genre'], [2, 3], true)) {
            return $data;
        }

        $mode = $data['modeTypesActivites'] ?? 'tous';
        $selection = $data['typesActivites'] ?? [];
        if ('tous' === $mode || [] === $selection) {
            unset($data['typesActivites']);
        } elseif ('exclusion' === $mode) {
            $inclus = array_values(array_diff($this->repository->findActivityIds(), $selection));
            if ([] === $inclus) {
                throw new \DomainException("Il n'est pas possible d'exclure tous les types d'activité.");
            }

            $data['typesActivites'] = $inclus;
            $data['typesActivitesExclus'] = $selection;
        }

        return $data;
    }
}
