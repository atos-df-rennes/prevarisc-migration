<?php

namespace App\Service;

use App\Repository\AdresseRueRepository;
use App\Repository\CommuneRepository;
use App\Repository\EtablissementAdresseRepository;

class AdresseAutocompleteService
{
    private const int LONGUEUR_CODE_POSTAL = 5;
    private const int LIMIT_PAR_DEFAUT = 50;
    private const int LIMIT_MAXIMUM = 50;

    public function __construct(
        private readonly CommuneRepository $communeRepository,
        private readonly AdresseRueRepository $adresseRueRepository,
        private readonly EtablissementAdresseRepository $etablissementAdresseRepository,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function searchCommunes(string $query, ?int $limit = null): array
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

    /**
     * @return array<int, array<string, mixed>>
     */
    public function searchVoies(string $codeInsee, string $query): array
    {
        return '' === $codeInsee ? [] : $this->adresseRueRepository->findForAutocomplete($codeInsee, $query);
    }

    /**
     * @return array<int, array{NUMERO_ADRESSE: string|null}>
     */
    public function searchNumeros(string $idRue): array
    {
        return '' === $idRue ? [] : $this->etablissementAdresseRepository->findDistinctNumerosByRue((int) $idRue);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLibelleCommune(string $codeInsee): ?array
    {
        return '' === $codeInsee ? null : $this->communeRepository->findRowByCodeInsee($codeInsee);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLibelleRue(string $idRue): ?array
    {
        return '' === $idRue ? null : $this->adresseRueRepository->findRowById((int) $idRue);
    }
}
