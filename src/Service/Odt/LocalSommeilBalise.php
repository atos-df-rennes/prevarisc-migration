<?php

namespace App\Service\Odt;

use App\Constant\GenreEtablissement;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class LocalSommeilBalise
{
    public function __construct(
        #[Autowire(param: 'app.local_sommeil_types')]
        private string $typesAvecSommeil
    ) {
    }

    /**
     * @param array<string, mixed> $informations
     */
    public function resoudre(array $informations): string
    {
        $genre = $informations['ID_GENRE'] ?? null;
        $type = $informations['ID_TYPE'] ?? null;
        $localSommeil = $informations['LOCALSOMMEIL_ETABLISSEMENTINFORMATIONS'] ?? null;

        if (!is_numeric($genre) || GenreEtablissement::ERP !== (int) $genre
            || !is_numeric($type)
            || !in_array($localSommeil, [true, 1, '1'], true)
            || in_array((int) $type, array_map(intval(...), explode(';', $this->typesAvecSommeil)), true)) {
            return '';
        }

        return 'h';
    }
}
