<?php

namespace App\Service\RessourcesSpecialisees\Etablissement\Genre;

use App\Constant\GenreEtablissement;
use App\Enum\CritereRessourceEtablissement as Critere;
use App\Service\RessourcesSpecialisees\Etablissement\AbstractRessourceSpecialiseeEtablissementGenre;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: (string) GenreEtablissement::IGH)]
class RessourceSpecialiseeIgh extends AbstractRessourceSpecialiseeEtablissementGenre
{
    protected function prefixe(): string
    {
        return 'igh';
    }

    protected function libelle(): string
    {
        return 'IGH';
    }

    protected function criteres(): array
    {
        return [Critere::Classes, Critere::Commissions, Critere::Groupements, Critere::Commune];
    }
}
