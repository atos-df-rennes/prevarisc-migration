<?php

namespace App\Service\RessourcesSpecialisees\Etablissement;

use App\Enum\CritereRessourceEtablissement;
use App\Repository\ClassementRepository;
use App\Repository\EtablissementActiviteRepository;
use App\Repository\EtablissementCategorieRepository;
use App\Repository\FamilleRepository;
use App\Repository\IghClasseRepository;
use App\Service\RessourcesSpecialisees\RessourcesSpecialiseesEtablissementTextGenerator;

/**
 * @phpstan-import-type FormData from RessourcesSpecialiseesEtablissementTextGenerator
 */
class CritereRessourceEtablissementLibelleur
{
    public function __construct(
        private readonly EtablissementActiviteRepository $activites,
        private readonly EtablissementCategorieRepository $categories,
        private readonly FamilleRepository $familles,
        private readonly IghClasseRepository $classes,
        private readonly ClassementRepository $classements,
    ) {
    }

    /**
     * @param FormData $formData
     */
    public function generate(CritereRessourceEtablissement $critere, array $formData): string
    {
        if (CritereRessourceEtablissement::Commissions === $critere) {
            return $formData['commissions'] ? "Sur les commissions de l'utilisateur" : 'Ignorer les commissions';
        }
        if (CritereRessourceEtablissement::Groupements === $critere) {
            return $formData['groupements'] ? "Sur les groupements de l'utilisateur" : 'Ignorer les groupements';
        }
        if (CritereRessourceEtablissement::Commune === $critere) {
            return $formData['commune'] ? "Sur la commune de l'utilisateur" : 'Ignorer la commune';
        }

        $exclus = CritereRessourceEtablissement::TypesActivites === $critere ? $formData['typesActivitesExclus'] ?? null : null;
        $selection = $exclus ?? $critere->selection($formData);
        if (null === $selection) {
            return match ($critere) {
                CritereRessourceEtablissement::TypesActivites => 'Tous les types',
                CritereRessourceEtablissement::Categories => 'Toutes les catégories',
                CritereRessourceEtablissement::Familles => 'Toutes les familles',
                CritereRessourceEtablissement::Classes => 'Toutes les classes',
                CritereRessourceEtablissement::Classements => 'Tous les classements',
            };
        }

        $libelles = array_map(fn (string $id): ?string => match ($critere) {
            CritereRessourceEtablissement::TypesActivites => $this->activites->find($id)?->getLibelle(),
            CritereRessourceEtablissement::Categories => $this->categories->find($id)?->getLibelle(),
            CritereRessourceEtablissement::Familles => $this->familles->find($id)?->getLibelle(),
            CritereRessourceEtablissement::Classes => $this->classes->find($id)?->getLibelle(),
            CritereRessourceEtablissement::Classements => $this->classements->find($id)?->getLibelle(),
        }, $selection);

        return (null !== $exclus ? 'Tous les types sauf ' : '').implode('-', array_filter($libelles));
    }
}
