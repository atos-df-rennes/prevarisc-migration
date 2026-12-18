<?php

namespace App\Controller\Dossier;

use App\Controller\Contract\DossierLateralNavigationInterface;
use App\Entity\Dossier;
use App\Form\Dossier\DossierTextesApplicablesType;
use App\Repository\DossierRepository;
use App\Service\Dossier as DossierService;
use App\Service\Dossier\DossierCreationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DossierTextesApplicablesController extends AbstractController implements DossierLateralNavigationInterface
{
    public function __construct(private readonly DossierService $dossierService, private readonly DossierRepository $dossierRepository, private readonly DossierCreationService $dossierCreationService, private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route(path: '/dossier/{id}/textes-applicables', name: 'dossier_textes_applicables', methods: ['GET'])]
    #[IsGranted('view_doss', subject: 'dossier')]
    public function textesApplicables(Dossier $dossier): Response
    {
        $textesApplicablesData = [];

        if (null !== $dossier->getId()) {
            $textesApplicablesData = $this->dossierService->getTextesApplicables($dossier->getId());
        }

        return $this->render('dossier/textes_applicables/textes_applicables.html.twig', [
            'dossier' => $dossier,
            'textesApplicables' => $textesApplicablesData,
        ]);
    }

    #[Route(path: '/dossier/{id}/textes-applicables/modifier', name: 'dossier_textes_applicables_edit', methods: ['GET', 'POST'])]
    #[IsGranted('edit_doss_ignore_verrou', subject: 'dossier')]
    public function editTextesApplicables(Request $request, Dossier $dossier): Response
    {
        // Pré-charge les relations
        if (null !== $dossier->getId()) {
            $this->dossierRepository->getTextesApplicablesByType($dossier->getId());
        }

        $form = $this->createForm(DossierTextesApplicablesType::class, $dossier);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            // Synchronise les textes applicables vers le premier établissement (pour visites et groupes de visites)
            // avant le flush pour éviter les transactions multiples
            $this->dossierCreationService->synchroniserTextesApplicablesVersEtablissement($dossier);
            $this->entityManager->flush();

            $this->addFlash('success', 'Les textes applicables ont été mis à jour avec succès.');

            return $this->redirectToRoute('dossier_textes_applicables', ['id' => $dossier->getId()]);
        }

        return $this->render('dossier/textes_applicables/edit_textes_applicables.html.twig', [
            'dossier' => $dossier,
            'form' => $form,
        ]);
    }
}
