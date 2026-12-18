<?php

namespace App\Controller\Etablissement;

use App\Controller\Contract\EtablissementLateralNavigationInterface;
use App\Entity\Etablissement;
use App\Form\TextesApplicablesEtablissementType;
use App\Repository\EtablissementRepository;
use App\Service\Etablissement as EtablissementService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class EtablissementTextesApplicablesController extends AbstractController implements EtablissementLateralNavigationInterface
{
    public function __construct(private readonly EtablissementService $etablissementService, private readonly EtablissementRepository $etablissementRepository, private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route(path: '/etablissement/{id}/textes-applicables', name: 'etablissement_textes_applicables')]
    #[IsGranted('view_ets', subject: 'etablissement')]
    public function textesApplicables(Etablissement $etablissement): Response
    {
        $etablissementData = $this->etablissementService->getTextesApplicables($etablissement->getId());

        return $this->render('etablissement/textes_applicables.html.twig', [
            'etablissement' => $etablissement,
            'textes_applicables' => $etablissementData,
        ]);
    }

    #[Route(path: '/etablissement/{id}/textes-applicables/modifier', name: 'etablissement_textes_applicables_edit')]
    #[IsGranted('edit_ets', subject: 'etablissement')]
    public function editTextesApplicables(Request $request, Etablissement $etablissement): Response
    {
        $this->etablissementRepository->getTextesApplicablesByType($etablissement->getId());
        $form = $this->createForm(TextesApplicablesEtablissementType::class, $etablissement);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            $this->addFlash('success', 'Les textes applicables ont bien été mis à jour.');

            return $this->redirectToRoute('etablissement_textes_applicables', ['id' => $etablissement->getId()]);
        }

        return $this->render('etablissement/edit_textes_applicables.html.twig', [
            'form' => $form,
            'etablissement' => $etablissement,
        ]);
    }
}
