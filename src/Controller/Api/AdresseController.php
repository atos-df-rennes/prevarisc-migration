<?php

namespace App\Controller\Api;

use App\Service\AdresseAutocompleteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

/**
 * API d'autocomplétion des adresses.
 * Port de Api_AdresseController + Service_Adresse + Model_DbTable_EtablissementAdresse.
 */
class AdresseController extends AbstractController
{
    public function __construct(
        private readonly AdresseAutocompleteService $adresseAutocompleteService,
    ) {
    }

    /**
     * Autocomplete des communes par nom ou code postal.
     */
    #[Route(path: '/api/2.0/adresse/get_communes', name: 'api_adresse_get_communes', options: ['expose' => true], methods: ['GET'])]
    public function getCommunes(
        #[MapQueryParameter] string $q = '',
        #[MapQueryParameter(flags: \FILTER_NULL_ON_FAILURE)] ?int $limit = null,
    ): JsonResponse {
        return new JsonResponse(['response' => $this->adresseAutocompleteService->searchCommunes($q, $limit)]);
    }

    /**
     * Voies d'une commune pour autocomplete.
     * Accepte GET (autocomplete) et POST (dossier search via AJAX).
     */
    #[Route(path: '/api/2.0/adresse/get_voies', name: 'api_adresse_get_voies', methods: ['GET', 'POST'])]
    public function getVoies(Request $request): JsonResponse
    {
        $codeInsee = null !== $request->query->get('code_insee')
            ? $request->query->getString('code_insee')
            : $request->request->getString('code_insee');
        $q = null !== $request->query->get('q')
            ? $request->query->getString('q')
            : $request->request->getString('q');

        return new JsonResponse(['response' => $this->adresseAutocompleteService->searchVoies($codeInsee, $q)]);
    }

    /**
     * Numéros de rue pour une voie donnée.
     * Accepte GET et POST.
     */
    #[Route(path: '/api/2.0/adresse/get_numeros', name: 'api_adresse_get_numeros', methods: ['GET', 'POST'])]
    public function getNumeros(Request $request): JsonResponse
    {
        $idRue = null !== $request->query->get('id_rue')
            ? $request->query->getString('id_rue')
            : $request->request->getString('id_rue');

        return new JsonResponse(['response' => $this->adresseAutocompleteService->searchNumeros($idRue)]);
    }

    /**
     * Récupère le libellé d'une commune par code INSEE.
     * Port de Api_Service_Adresse::getLibelleCommune.
     */
    #[Route(path: '/api/2.0/adresse/get_libelle_commune', name: 'api_adresse_get_libelle_commune', methods: ['GET'])]
    public function getLibelleCommune(#[MapQueryParameter(name: 'code_insee')] string $codeInsee = ''): JsonResponse
    {
        return new JsonResponse(['response' => $this->adresseAutocompleteService->getLibelleCommune($codeInsee)]);
    }

    /**
     * Récupère le libellé d'une rue par son ID.
     * Port de Api_Service_Adresse::getLibelleRue.
     */
    #[Route(path: '/api/2.0/adresse/get_libelle_rue', name: 'api_adresse_get_libelle_rue', methods: ['GET'])]
    public function getLibelleRue(#[MapQueryParameter] string $idRue = ''): JsonResponse
    {
        return new JsonResponse(['response' => $this->adresseAutocompleteService->getLibelleRue($idRue)]);
    }
}
