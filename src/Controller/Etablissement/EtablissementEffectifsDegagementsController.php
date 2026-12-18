<?php

namespace App\Controller\Etablissement;

use App\Constant\NomInterneCapsule;
use App\Controller\Contract\EtablissementLateralNavigationInterface;
use App\Dto\Descriptif\DescriptifFormData;
use App\Entity\Etablissement;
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

class EtablissementEffectifsDegagementsController extends AbstractController implements EtablissementLateralNavigationInterface
{
    public function __construct(private readonly DescriptifService $descriptifService, private readonly DescriptifFormHydrator $descriptifFormHydrator, private readonly DescriptifFormBuilder $descriptifFormBuilder, private readonly DescriptifFormPersister $descriptifFormPersister, private readonly LoggerInterface $logger, private readonly FormFactoryInterface $formFactory)
    {
    }

    /**
     * Affiche et traite le formulaire d'édition des effectifs et dégagements de l'établissement.
     */
    #[Route(path: '/etablissement/{id}/effectifs-degagements/modifier', name: 'etablissement_effectifs_degagements_edit', methods: ['GET', 'POST'])]
    #[IsGranted('effectifs_degagements_ets')]
    #[IsGranted('edit_ets', subject: 'etablissement')]
    public function editEffectifsDegagements(Etablissement $etablissement, Request $request): Response
    {
        $data = $this->descriptifService->getForEtablissement($etablissement, NomInterneCapsule::EFFECTIFS_DEGAGEMENTS_ETABLISSEMENT);

        $formData = $this->descriptifFormHydrator->hydrateFromEtablissement($etablissement, $data['rubriques']);
        $form = $this->descriptifFormBuilder->buildForm($this->formFactory, $formData, $data['rubriques']);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                /** @var DescriptifFormData $submittedData */
                $submittedData = $form->getData();
                $this->descriptifFormPersister->persistForEtablissement($etablissement, $submittedData, $data['rubriques']);
                $this->addFlash('success', 'Les effectifs et dégagements ont bien été mis à jour.');
            } catch (\Exception $e) {
                $this->logger->error('Erreur lors de la sauvegarde des effectifs et dégagements', [
                    'etablissement_id' => $etablissement->getId(),
                    'exception' => $e->getMessage(),
                ]);
                $this->addFlash('danger', "Les effectifs et dégagements n'ont pas été mis à jour. Veuillez réessayer.");
            }

            return $this->redirectToRoute('etablissement_effectifs_degagements', ['id' => $etablissement->getId()]);
        }

        return $this->render('etablissement/_informations/edit_effectifs_degagements.html.twig', [
            'etablissement' => $etablissement,
            'capsule' => $data['capsule'],
            'rubriques' => $data['rubriques'],
            'form' => $form,
        ]);
    }

    /**
     * Affiche l'onglet Effectifs et Dégagements de l'établissement.
     */
    #[Route(path: '/etablissement/{id}/effectifs-degagements', name: 'etablissement_effectifs_degagements', methods: ['GET'])]
    #[IsGranted('effectifs_degagements_ets')]
    #[IsGranted('view_ets', subject: 'etablissement')]
    public function effectifsDegagements(Etablissement $etablissement): Response
    {
        $data = $this->descriptifService->getForEtablissement($etablissement, NomInterneCapsule::EFFECTIFS_DEGAGEMENTS_ETABLISSEMENT);

        return $this->render('etablissement/_informations/effectifs_degagements.html.twig', [
            'etablissement' => $etablissement,
            'capsule' => $data['capsule'],
            'rubriques' => $data['rubriques'],
        ]);
    }
}
