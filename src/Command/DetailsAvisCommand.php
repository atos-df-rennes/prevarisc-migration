<?php

declare(strict_types=1);

namespace App\Command;

use App\Platau\AvisApi;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(
    name: 'platau:details-avis',
    description: "Affiche les détails d'un avis.",
    aliases: ['details-avis'],
)]
final readonly class DetailsAvisCommand extends AbstractPlatauDetailsCommand
{
    protected const string ERREUR_LECTURE = 'Échec de la lecture de l’avis Plat’AU.';

    public function __construct(private AvisApi $avis)
    {
    }

    protected function details(string $id): array
    {
        return $this->avis->details($id);
    }
}
