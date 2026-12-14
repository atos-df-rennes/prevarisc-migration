<?php

namespace App\Service\RessourcesSpecialisees\Etablissement\Genre;

use App\Constant\GenreEtablissement;
use App\Enum\CritereRessourceEtablissement as Critere;
use App\Service\RessourcesSpecialisees\Etablissement\AbstractRessourceSpecialiseeEtablissementGenre;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: (string) GenreEtablissement::MANIFESTATION_TEMPORAIRE)]
class RessourceSpecialiseeManifestationTemporaire extends AbstractRessourceSpecialiseeEtablissementGenre
{
    protected function prefixe(): string
    {
        return 'temp';
    }

    protected function libelle(): string
    {
        return 'Manifestation temporaire';
    }

    protected function criteres(): array
    {
        return [Critere::Groupements, Critere::Commune];
    }
}
