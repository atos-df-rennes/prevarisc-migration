<?php

namespace App\Service;

use App\Repository\CommuneRepository;

class CommuneAutocompleteService
{
    private const int LONGUEUR_CODE_POSTAL = 5;
    private const int LIMIT_PAR_DEFAUT = 50;
    private const int LIMIT_MAXIMUM = 50;

    public function __construct(
        private readonly CommuneRepository $communeRepository,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function search(string $query, ?int $limit = self::LIMIT_PAR_DEFAUT): array
    {
        if ('' === $query) {
            return [];
        }

        $limit = max(1, min(self::LIMIT_MAXIMUM, $limit ?? self::LIMIT_PAR_DEFAUT));

        if (self::LONGUEUR_CODE_POSTAL === strlen($query) && is_numeric($query)) {
            return $this->communeRepository->findByCodePostal($query, $limit);
        }

        return $this->communeRepository->findByLibelle($query, $limit);
    }
}
