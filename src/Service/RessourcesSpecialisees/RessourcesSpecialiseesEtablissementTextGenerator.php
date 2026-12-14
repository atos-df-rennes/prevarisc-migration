<?php

namespace App\Service\RessourcesSpecialisees;

use App\Interfaces\RessourceSpecialiseeEtablissementGenre;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;

/**
 * @phpstan-type FormData array{
 *     text: string,
 *     genre: int|string,
 *     typesActivites?: array<int, string>,
 *     typesActivitesExclus?: array<int, string>,
 *     modeTypesActivites?: string,
 *     categories?: array<int, string>,
 *     familles?: array<int, string>,
 *     classes?: array<int, string>,
 *     classements?: array<int, string>,
 *     commissions: bool|int|string,
 *     groupements: bool|int|string,
 *     commune: bool|int|string
 * }
 */
class RessourcesSpecialiseesEtablissementTextGenerator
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
        $formText = $formData['text'];

        if ('' !== $formText) {
            return $formText;
        }

        return $this->createTexter((int) $formData['genre'])->generateText($formData);
    }

    private function createTexter(int $genreId): RessourceSpecialiseeEtablissementGenre
    {
        if (!$this->genres->has((string) $genreId)) {
            throw new \InvalidArgumentException(\sprintf('Genre %d inconnu', $genreId));
        }

        return $this->genres->get((string) $genreId);
    }
}
