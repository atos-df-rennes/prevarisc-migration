<?php

namespace App\Service\RessourcesSpecialisees\Etablissement\Namer;

use App\Interfaces\RessourcesSpecialiseesEtablissementNamer;
use App\Service\RessourcesSpecialisees\RessourcesSpecialiseesEtablissementTextGenerator;

/**
 * @phpstan-import-type FormData from RessourcesSpecialiseesEtablissementTextGenerator
 */
final class RessourcesSpecialiseesZoneNamer implements RessourcesSpecialiseesEtablissementNamer
{
    /**
     * @param FormData $formData
     */
    public function generateName(array $formData): string
    {
        $name = 'zone_';

        $classements = $formData['classements'] ?? ['0'];

        return $name.implode('-', $classements).'_'.$formData['groupements'].'_'.$formData['commune'];
    }
}
