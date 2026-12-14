<?php

namespace App\Service\RessourcesSpecialisees\Etablissement;

use App\Enum\CritereRessourceEtablissement;
use App\Interfaces\RessourceSpecialiseeEtablissementGenre;
use App\Service\RessourcesSpecialisees\RessourcesSpecialiseesEtablissementTextGenerator;

/**
 * @phpstan-import-type FormData from RessourcesSpecialiseesEtablissementTextGenerator
 */
abstract class AbstractRessourceSpecialiseeEtablissementGenre implements RessourceSpecialiseeEtablissementGenre
{
    public function __construct(protected readonly CritereRessourceEtablissementLibelleur $libelleur)
    {
    }

    abstract protected function prefixe(): string;

    abstract protected function libelle(): string;

    /**
     * @return list<CritereRessourceEtablissement>
     */
    abstract protected function criteres(): array;

    public function generateName(array $formData): string
    {
        $formData = $this->normaliser($formData);
        $segments = array_map(static fn (CritereRessourceEtablissement $critere): string => $critere->nameSegment($formData), $this->criteres());

        return $this->prefixe().'_'.implode('_', $segments);
    }

    public function generateText(array $formData): string
    {
        $formData = $this->normaliser($formData);
        $segments = array_map(fn (CritereRessourceEtablissement $critere): string => $this->libelleur->generate($critere, $formData), $this->criteres());

        return $this->libelle().' ('.implode(' - ', array_filter($segments)).')';
    }

    /**
     * @param FormData $formData
     *
     * @return FormData
     */
    protected function normaliser(array $formData): array
    {
        return $formData;
    }
}
