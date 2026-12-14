<?php

namespace App\Interfaces;

use App\Service\RessourcesSpecialisees\RessourcesSpecialiseesEtablissementTextGenerator;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * @phpstan-import-type FormData from RessourcesSpecialiseesEtablissementTextGenerator
 */
#[AutoconfigureTag]
interface RessourceSpecialiseeEtablissementGenre
{
    /**
     * @param FormData $formData
     */
    public function generateName(array $formData): string;

    /**
     * @param FormData $formData
     */
    public function generateText(array $formData): string;
}
