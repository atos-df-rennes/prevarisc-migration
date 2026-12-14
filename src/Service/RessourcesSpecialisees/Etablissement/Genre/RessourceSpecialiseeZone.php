<?php

namespace App\Service\RessourcesSpecialisees\Etablissement\Genre;

use App\Constant\GenreEtablissement;
use App\Enum\CritereRessourceEtablissement as Critere;
use App\Service\RessourcesSpecialisees\Etablissement\AbstractRessourceSpecialiseeEtablissementGenre;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: (string) GenreEtablissement::ZONE)]
class RessourceSpecialiseeZone extends AbstractRessourceSpecialiseeEtablissementGenre
{
    protected function prefixe(): string
    {
        return 'zone';
    }

    protected function libelle(): string
    {
        return 'Zone';
    }

    protected function criteres(): array
    {
        return [Critere::Classements, Critere::Groupements, Critere::Commune];
    }
}
