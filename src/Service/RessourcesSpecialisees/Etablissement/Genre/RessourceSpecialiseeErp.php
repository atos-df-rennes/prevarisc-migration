<?php

namespace App\Service\RessourcesSpecialisees\Etablissement\Genre;

use App\Constant\GenreEtablissement;
use App\Enum\CritereRessourceEtablissement as Critere;
use App\Service\RessourcesSpecialisees\Etablissement\AbstractRessourceSpecialiseeEtablissementGenre;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: (string) GenreEtablissement::ERP)]
class RessourceSpecialiseeErp extends AbstractRessourceSpecialiseeEtablissementGenre
{
    protected function prefixe(): string
    {
        return 'erp';
    }

    protected function libelle(): string
    {
        return 'Établissement';
    }

    protected function criteres(): array
    {
        return [Critere::TypesActivites, Critere::Categories, Critere::Commissions, Critere::Groupements, Critere::Commune];
    }
}
