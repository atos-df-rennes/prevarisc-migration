<?php

namespace App\Controller\Dossier;

use App\Constant\NomInterneCapsule;
use App\Controller\Contract\DossierLateralNavigationInterface;
use App\Dto\Descriptif\DescriptifFormData;
use App\Entity\Dossier;
use App\Service\Descriptif as DescriptifService;
use App\Service\Descriptif\DescriptifFormBuilder;
use App\Service\Descriptif\DescriptifFormHydrator;
use App\Service\Descriptif\DescriptifFormPersister;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DossierVerificationsTechniquesController extends AbstractController implements DossierLateralNavigationInterface
{
    public function __construct(private readonly DescriptifService $descriptifService, private readonly DescriptifFormHydrator $descriptifFormHydrator, private readonly DescriptifFormBuilder $descriptifFormBuilder, private readonly DescriptifFormPersister $descriptifFormPersister, private readonly FormFactoryInterface $formFactory, private readonly LoggerInterface $logger)
    {
    }

    /**
     * Affiche l'onglet Vérifications techniques du dossier.
     */
    #[Route(path: '/dossier/{id}/verifications-techniques', name: 'dossier_verifications_techniques', methods: ['GET'])]
    #[IsGranted('verifications_techniques')]
    #[IsGranted('view_doss', subject: 'dossier')]
    public function verificationsTechniques(Dossier $dossier): Response
    {
        $data = $this->descriptifService->getForDossier($dossier, NomInterneCapsule::DESCRIPTIF_VERIFICATIONS_TECHNIQUES);

        return $this->render('dossier/_verifications_techniques.html.twig', [
            'dossier' => $dossier,
            'capsule' => $data['capsule'],
            'rubriques' => $data['rubriques'],
        ]);
    }

    /**
     * Affiche et traite le formulaire d'édition des vérifications techniques du dossier.
     */
    #[Route(path: '/dossier/{id}/verifications-techniques/modifier', name: 'dossier_verifications_techniques_edit', methods: ['GET', 'POST'])]
    #[IsGranted('verifications_techniques')]
    #[IsGranted('edit_doss_ignore_verrou', subject: 'dossier')]
    public function editVerificationsTechniques(Dossier $dossier, Request $request): Response
    {
        $data = $this->descriptifService->getForDossier($dossier, NomInterneCapsule::DESCRIPTIF_VERIFICATIONS_TECHNIQUES);

        $formData = $this->descriptifFormHydrator->hydrateFromDossier($dossier, $data['rubriques']);
        $form = $this->descriptifFormBuilder->buildForm($this->formFactory, $formData, $data['rubriques']);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                /** @var DescriptifFormData $submittedData */
                $submittedData = $form->getData();
                $this->descriptifFormPersister->persistForDossier($dossier, $submittedData, $data['rubriques']);
                $this->addFlash('success', 'Les vérifications techniques ont bien été mises à jour.');
            } catch (\Exception $e) {
                $this->logger->error('Erreur lors de la sauvegarde des vérifications techniques', [
                    'dossier_id' => $dossier->getId(),
                    'exception' => $e->getMessage(),
                ]);
                $this->addFlash('danger', "Les vérifications techniques n'ont pas été mises à jour. Veuillez réessayer.");
            }

            return $this->redirectToRoute('dossier_verifications_techniques', ['id' => $dossier->getId()]);
        }

        return $this->render('dossier/edit_verifications_techniques.html.twig', [
            'dossier' => $dossier,
            'capsule' => $data['capsule'],
            'rubriques' => $data['rubriques'],
            'form' => $form,
        ]);
    }
}
