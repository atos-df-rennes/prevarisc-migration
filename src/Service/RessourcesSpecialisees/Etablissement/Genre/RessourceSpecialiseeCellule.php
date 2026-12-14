<?php

namespace App\Service\RessourcesSpecialisees\Etablissement\Genre;

use App\Constant\GenreEtablissement;
use App\Enum\CritereRessourceEtablissement as Critere;
use App\Service\RessourcesSpecialisees\Etablissement\AbstractRessourceSpecialiseeEtablissementGenre;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(index: (string) GenreEtablissement::CELLULE)]
class RessourceSpecialiseeCellule extends AbstractRessourceSpecialiseeEtablissementGenre
{
    protected function prefixe(): string
    {
        return 'cell';
    }

    protected function libelle(): string
    {
        return 'Cellule';
    }

    protected function criteres(): array
    {
        return [Critere::TypesActivites, Critere::Categories];
    }

    protected function normaliser(array $formData): array
    {
        unset($formData['categories']);

        return $formData;
    }

    public function generateText(array $formData): string
    {
        // Conserver le séparateur historique même lorsque les activités n'ont aucun libellé.
        return 'Cellule ('.$this->libelleur->generate(Critere::TypesActivites, $formData).' - Toutes les catégories)';
    }
}
