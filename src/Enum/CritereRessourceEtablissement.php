<?php

namespace App\Enum;

use App\Service\RessourcesSpecialisees\RessourcesSpecialiseesEtablissementTextGenerator;

/**
 * @phpstan-import-type FormData from RessourcesSpecialiseesEtablissementTextGenerator
 */
enum CritereRessourceEtablissement
{
    case TypesActivites;
    case Categories;
    case Familles;
    case Classes;
    case Classements;
    case Commissions;
    case Groupements;
    case Commune;

    /**
     * @param FormData $formData
     *
     * @return array<int, string>|null
     */
    public function selection(array $formData): ?array
    {
        return match ($this) {
            self::TypesActivites => $formData['typesActivites'] ?? null,
            self::Categories => $formData['categories'] ?? null,
            self::Familles => $formData['familles'] ?? null,
            self::Classes => $formData['classes'] ?? null,
            self::Classements => $formData['classements'] ?? null,
            self::Commissions, self::Groupements, self::Commune => null,
        };
    }

    /**
     * @param FormData $formData
     */
    public function nameSegment(array $formData): string
    {
        return match ($this) {
            self::Commissions => (string) $formData['commissions'],
            self::Groupements => (string) $formData['groupements'],
            self::Commune => (string) $formData['commune'],
            default => implode('-', $this->selection($formData) ?? ['0']),
        };
    }
}
