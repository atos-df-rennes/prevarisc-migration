<?php

namespace App\Controller\Etablissement;

use App\Constant\NomInterneCapsule;
use App\Controller\Contract\EtablissementLateralNavigationInterface;
use App\Dto\Descriptif\DescriptifFormData;
use App\Entity\Etablissement;
use App\Form\DescriptifOriginalType;
use App\Service\Descriptif as DescriptifService;
use App\Service\Descriptif\DescriptifFormBuilder;
use App\Service\Descriptif\DescriptifFormHydrator;
use App\Service\Descriptif\DescriptifFormPersister;
use App\Service\Etablissement as EtablissementService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class EtablissementDescriptifController extends AbstractController implements EtablissementLateralNavigationInterface
{
    public function __construct(private readonly EtablissementService $etablissementService, private readonly DescriptifService $descriptifService, private readonly DescriptifFormHydrator $descriptifFormHydrator, private readonly DescriptifFormBuilder $descriptifFormBuilder, private readonly DescriptifFormPersister $descriptifFormPersister, #[Autowire(param: 'app.descriptif_personnalise')] private readonly bool $descriptifPersonnalise, private readonly LoggerInterface $logger, private readonly FormFactoryInterface $formFactory)
    {
    }

    /**
     * Affiche l'onglet Descriptif de l'établissement.
     * Si PREVARISC_DESCRIPTIF_PERSONNALISE est activé, affiche les formulaires personnalisés.
     * Sinon, affiche le descriptif original (champs fixes).
     */
    #[Route(path: '/etablissement/{id}/descriptif', name: 'etablissement_descriptif', methods: ['GET'])]
    #[IsGranted('view_ets', subject: 'etablissement')]
    public function descriptif(Etablissement $etablissement): Response
    {
        if (!$this->descriptifPersonnalise) {
            $data = $this->etablissementService->getDescriptifOriginal($etablissement);

            return $this->render('etablissement/descriptif_original.html.twig', [
                'etablissement' => $etablissement,
                'descriptif' => $data['descriptif'],
                'historique' => $data['historique'],
                'derogation' => $data['derogation'],
                'techniquesGroupes' => $data['techniquesGroupes'],
            ]);
        }

        $data = $this->descriptifService->getForEtablissement($etablissement, NomInterneCapsule::DESCRIPTIF_ETABLISSEMENT);

        return $this->render('etablissement/_informations/descriptif_personnalise.html.twig', [
            'etablissement' => $etablissement,
            'capsule' => $data['capsule'],
            'rubriques' => $data['rubriques'],
        ]);
    }

    /**
     * Retourne le contenu du descriptif original pour la modale (sans layout).
     */
    #[Route(path: '/etablissement/{id}/descriptif-original', name: 'etablissement_descriptif_original', methods: ['GET'], defaults: ['_etablissement_lateral_nav' => false])]
    #[IsGranted('view_ets', subject: 'etablissement')]
    public function descriptifOriginal(Etablissement $etablissement, Request $request): Response
    {
        if (!$request->isXmlHttpRequest()) {
            throw $this->createNotFoundException();
        }

        $data = $this->etablissementService->getDescriptifOriginal($etablissement);

        return $this->render('etablissement/_descriptif_original_content.html.twig', [
            'descriptif' => $data['descriptif'],
            'historique' => $data['historique'],
            'derogation' => $data['derogation'],
            'techniquesGroupes' => $data['techniquesGroupes'],
        ]);
    }

    /**
     * Affiche et traite le formulaire d'édition du descriptif.
     * Si PREVARISC_DESCRIPTIF_PERSONNALISE est activé, gère les formulaires personnalisés (POST).
     * Sinon, gère le descriptif original (champs fixes).
     */
    #[Route(path: '/etablissement/{id}/descriptif/modifier', name: 'etablissement_descriptif_modifier', methods: ['GET', 'POST'])]
    #[IsGranted('edit_ets', subject: 'etablissement')]
    public function editDescriptifOriginal(Etablissement $etablissement, Request $request): Response
    {
        if ($this->descriptifPersonnalise) {
            return $this->editDescriptifPersonnalise($etablissement, $request, $this->formFactory);
        }

        $form = $this->createForm(DescriptifOriginalType::class, $etablissement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->etablissementService->saveDescriptifOriginal();
                $this->addFlash('success', 'Les descriptifs ont bien été mis à jour.');
            } catch (\Exception $e) {
                $this->logger->error('Erreur lors de la sauvegarde du descriptif original', [
                    'etablissement_id' => $etablissement->getId(),
                    'exception' => $e->getMessage(),
                ]);
                $this->addFlash('danger', "Les descriptifs n'ont pas été mis à jour. Veuillez réessayer.");
            }

            return $this->redirectToRoute('etablissement_descriptif', ['id' => $etablissement->getId()]);
        }

        return $this->render('etablissement/edit_descriptif_original.html.twig', [
            'etablissement' => $etablissement,
            'form' => $form,
        ]);
    }

    /**
     * Gère l'édition du descriptif personnalisé (formulaire personnalisé).
     * Appelée par editDescriptifOriginal lorsque PREVARISC_DESCRIPTIF_PERSONNALISE est activé.
     */
    private function editDescriptifPersonnalise(Etablissement $etablissement, Request $request, FormFactoryInterface $formFactory): Response
    {
        $data = $this->descriptifService->getForEtablissement($etablissement, NomInterneCapsule::DESCRIPTIF_ETABLISSEMENT);

        $formData = $this->descriptifFormHydrator->hydrateFromEtablissement($etablissement, $data['rubriques']);
        $form = $this->descriptifFormBuilder->buildForm($formFactory, $formData, $data['rubriques']);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                /** @var DescriptifFormData $submittedData */
                $submittedData = $form->getData();
                $this->descriptifFormPersister->persistForEtablissement($etablissement, $submittedData, $data['rubriques']);
                $this->addFlash('success', 'Les descriptifs ont bien été mis à jour.');
            } catch (\Exception $e) {
                $this->logger->error('Erreur lors de la sauvegarde du descriptif personnalisé', [
                    'etablissement_id' => $etablissement->getId(),
                    'exception' => $e->getMessage(),
                ]);
                $this->addFlash('danger', "Les descriptifs n'ont pas été mis à jour. Veuillez réessayer.");
            }

            return $this->redirectToRoute('etablissement_descriptif', ['id' => $etablissement->getId()]);
        }

        return $this->render('etablissement/_informations/edit_descriptif_personnalise.html.twig', [
            'etablissement' => $etablissement,
            'capsule' => $data['capsule'],
            'rubriques' => $data['rubriques'],
            'form' => $form,
        ]);
    }
}
