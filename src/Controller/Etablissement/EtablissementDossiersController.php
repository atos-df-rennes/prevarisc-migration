<?php

namespace App\Controller\Etablissement;

use App\Constant\DossierType;
use App\Controller\Contract\EtablissementLateralNavigationInterface;
use App\Entity\Etablissement;
use App\Repository\DossierRepository;
use App\Repository\EtablissementRepository;
use App\Service\Dossier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class EtablissementDossiersController extends AbstractController implements EtablissementLateralNavigationInterface
{
    public function __construct(private readonly DossierRepository $dossierRepository, private readonly EtablissementRepository $etablissementRepository, private readonly Dossier $dossierService, #[Autowire(param: 'app.nb_dossiers_a_afficher')] private readonly int $nbDossiersAAfficher)
    {
    }

    #[Route(path: '/etablissement/{id}/dossiers', name: 'etablissement_dossiers', methods: ['GET'])]
    #[IsGranted('view_ets', subject: 'etablissement')]
    public function getDossiers(
        Etablissement $etablissement
    ): Response {
        $id = $etablissement->getId();

        // Récupération des dossiers par type (limités à nbDossiersAAfficher en SQL)
        $etudes = $this->dossierRepository->getDossiersEtablissement($id, [DossierType::ETUDE], false, $this->nbDossiersAAfficher);
        $visites = $this->dossierRepository->getDossiersEtablissement($id, DossierType::TYPES_VISITE, false, $this->nbDossiersAAfficher);
        $autres = $this->dossierRepository->getDossiersEtablissement($id, DossierType::TYPES_PRINCIPAUX, true, $this->nbDossiersAAfficher);

        // Comptage total par type
        $nbEtudes = $this->dossierRepository->countDossiersEtablissement($id, [DossierType::ETUDE]);
        $nbVisites = $this->dossierRepository->countDossiersEtablissement($id, DossierType::TYPES_VISITE);
        $nbAutres = $this->dossierRepository->countDossiersEtablissement($id, DossierType::TYPES_PRINCIPAUX, true);

        return $this->render('etablissement/dossiers.html.twig', [
            'etablissement' => $etablissement,
            'etudes' => $this->dossierService->extraireDonneesUtiles($etudes),
            'visites' => $this->dossierService->extraireDonneesUtiles($visites),
            'autres' => $this->dossierService->extraireDonneesUtiles($autres),
            'nbEtudes' => $nbEtudes,
            'nbVisites' => $nbVisites,
            'nbAutres' => $nbAutres,
            'nbElemMax' => $this->nbDossiersAAfficher,
        ]);
    }

    #[Route(path: '/etablissement/get-dossiers-after-n', name: 'etablissement_get_dossiers_after_n', methods: ['POST'], defaults: ['_etablissement_lateral_nav' => false])]
    public function getDossiersAfterN(Request $request): Response
    {
        $id = $request->request->getInt('id');
        if (0 === $id) {
            return new Response('');
        }

        $typeDossier = $request->request->get('typeDossier');

        // Récupération des dossiers selon le type, en démarrant après les N premiers (offset SQL)
        $dossiers = match ($typeDossier) {
            'etudes' => $this->dossierRepository->getDossiersEtablissement($id, [DossierType::ETUDE], false, null, $this->nbDossiersAAfficher),
            'visites' => $this->dossierRepository->getDossiersEtablissement($id, DossierType::TYPES_VISITE, false, null, $this->nbDossiersAAfficher),
            'autres' => $this->dossierRepository->getDossiersEtablissement($id, DossierType::TYPES_PRINCIPAUX, true, null, $this->nbDossiersAAfficher),
            default => throw new \InvalidArgumentException('Type de dossier invalide.'),
        };

        if ([] === $dossiers) {
            return new Response('');
        }

        $etablissement = $this->etablissementRepository->find($id);
        $dossierDonnantAvisId = null !== $etablissement && null !== $etablissement->getDossierDonnantAvis()
            ? $etablissement->getDossierDonnantAvis()->getId()
            : null;

        // Génération du HTML
        $html = '';
        foreach ($this->dossierService->extraireDonneesUtiles($dossiers) as $dossier) {
            $html .= $this->renderView('etablissement/dossiers/_item.html.twig', [
                'dossier' => $dossier,
                'dossierDonnantAvisId' => $dossierDonnantAvisId,
            ]);
        }

        return new Response($html);
    }
}
