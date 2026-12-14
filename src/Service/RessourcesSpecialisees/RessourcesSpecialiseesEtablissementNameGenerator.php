<?php

namespace App\Service\RessourcesSpecialisees;

use App\Interfaces\RessourceSpecialiseeEtablissementGenre;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;

/**
 * @phpstan-import-type FormData from RessourcesSpecialiseesEtablissementTextGenerator
 */
class RessourcesSpecialiseesEtablissementNameGenerator
{
    /**
     * @param ServiceLocator<RessourceSpecialiseeEtablissementGenre> $genres
     */
    public function __construct(
        #[AutowireLocator(RessourceSpecialiseeEtablissementGenre::class)]
        private readonly ServiceLocator $genres,
    ) {
    }

    public function fromRequest(Request $request): string
    {
        /** @var FormData $formData */
        $formData = $request->request->all('ressource_specialisee_etablissement');

        $name = 'etablissement_';
        $namer = $this->createNamer((int) $formData['genre']);

        return $name.$namer->generateName($formData);
    }

    private function createNamer(int $genreId): RessourceSpecialiseeEtablissementGenre
    {
        if (!$this->genres->has((string) $genreId)) {
            throw new \InvalidArgumentException(\sprintf('Genre %d inconnu', $genreId));
        }

        return $this->genres->get((string) $genreId);
    }
}
