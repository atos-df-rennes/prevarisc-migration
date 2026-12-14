<?php

namespace App\Service\RessourcesSpecialisees\Etablissement\Genre;

use App\Constant\GenreEtablissement;
use App\Enum\CritereRessourceEtablissement as Critere;
use App\Service\RessourcesSpecialisees\Etablissement\AbstractRessourceSpecialiseeEtablissementGenre;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: (string) GenreEtablissement::HABITATION)]
class RessourceSpecialiseeHabitation extends AbstractRessourceSpecialiseeEtablissementGenre
{
    protected function prefixe(): string
    {
        return 'hab';
    }

    protected function libelle(): string
    {
        return 'Habitation';
    }

    protected function criteres(): array
    {
        return [Critere::Familles, Critere::Groupements, Critere::Commune];
    }
}
