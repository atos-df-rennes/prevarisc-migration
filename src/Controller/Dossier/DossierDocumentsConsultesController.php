<?php

namespace App\Controller\Dossier;

use App\Controller\Contract\DossierLateralNavigationInterface;
use App\Entity\Dossier;
use App\Entity\DossierDocumentConsulte;
use App\Entity\DossierNatureListe;
use App\Entity\ListeDocumentAjoute;
use App\Entity\ListeDocumentConsulte;
use App\Form\Dossier\DossierDocumentConsulteType;
use App\Form\Dossier\ListeDocumentAjouteType;
use App\Service\Dossier\DossierDocumentsConsultesService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class DossierDocumentsConsultesController extends AbstractController implements DossierLateralNavigationInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager, private readonly DossierDocumentsConsultesService $documentsConsultesService)
    {
    }

    #[Route(path: '/dossier/{id}/documents-consultes', name: 'dossier_documents_consultes', methods: ['GET'])]
    #[IsGranted('view_doss', subject: 'dossier')]
    public function index(Dossier $dossier): Response
    {
        return $this->renderList($dossier);
    }

    private function renderList(Dossier $dossier, ?FormInterface $submittedForm = null): Response
    {
        $documentsConsultables = $this->documentsConsultesService->getDocumentsConsultables($dossier);
        $canEdit = $this->isGranted('edit_doss', $dossier);
        $forms = [];

        $formFor = fn (string $name): ?FormInterface => $submittedForm?->getName() === $name ? $submittedForm : null;

        // La collection documentsAjoutes est LAZY par défaut. Sans cet appel, Doctrine
        // émettra une requête par accès dans le template (N+1). On force le chargement ici.
        $dossier->getDocumentsAjoutes()->toArray();

        // Index des documents consultés par leur ID_DOC pour un lookup O(1) lors de la séparation.
        $documentsConsultesMap = [];
        foreach ($dossier->getDocumentsConsultes()->toArray() as $documentConsulte) {
            $documentsConsultesMap[$documentConsulte->getDocument()] = $documentConsulte;
        }

        // Conformément au legacy, les documents déjà renseignés apparaissent en tête de liste,
        // suivis des documents consultables non encore renseignés.
        $documentsConsultes = [];
        $documentsNonConsultes = [];
        foreach ($documentsConsultables as $doc) {
            $docId = (string) $doc->getId();
            if (isset($documentsConsultesMap[$docId])) {
                $documentsConsultes[] = ['doc' => $doc, 'documentConsulte' => $documentsConsultesMap[$docId]];
                $document = $documentsConsultesMap[$docId];
                $route = 'dossier_documents_consultes_edit';
                $params = ['id' => $dossier->getId(), 'idDocumentConsulte' => $document->getId()];
            } else {
                $documentsNonConsultes[] = $doc;
                $document = new DossierDocumentConsulte();
                $route = 'dossier_documents_consultes_add';
                $params = ['id' => $dossier->getId(), 'idDocumentConsultable' => $docId];
            }

            if ($canEdit) {
                $name = 'doc_consulte_'.$docId;
                $form = $formFor($name) ?? $this->namedForm($name, DossierDocumentConsulteType::class, $document, $route, $params);
                $forms[$name] = $form->createView();
            }
        }

        if ($canEdit) {
            foreach ($dossier->getDocumentsAjoutes() as $document) {
                $name = 'doc_ajoute_'.$document->getId();
                $form = $formFor($name) ?? $this->namedForm($name, ListeDocumentAjouteType::class, $document, 'dossier_documents_ajoutes_edit', ['id' => $dossier->getId(), 'idDocumentAjoute' => $document->getId()]);
                $forms[$name] = $form->createView();
            }
            $name = 'doc_ajoute_new';
            $form = $formFor($name) ?? $this->namedForm($name, ListeDocumentAjouteType::class, new ListeDocumentAjoute(), 'dossier_documents_ajoutes_add', ['id' => $dossier->getId()]);
            $forms[$name] = $form->createView();
        }

        return $this->render('dossier/documents_consultes/documents_consultes.html.twig', [
            'dossier' => $dossier,
            'documentsConsultes' => $documentsConsultes,
            'documentsNonConsultes' => $documentsNonConsultes,
            'forms' => $forms,
            'can_edit_dossier' => $canEdit,
            'openForm' => $submittedForm?->getName(),
        ], $submittedForm instanceof FormInterface ? new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY) : null);
    }

    /**
     * @param class-string<FormTypeInterface> $type
     * @param array<string, int|string|null>  $params
     */
    private function namedForm(string $name, string $type, object $data, string $route, array $params): FormInterface
    {
        return $this->container->get('form.factory')->createNamed($name, $type, $data, [
            'action' => $this->generateUrl($route, $params),
        ]);
    }

    #[Route(path: '/dossier/{id}/documents-consultes/{idDocumentConsultable}/ajouter', name: 'dossier_documents_consultes_add', methods: ['POST'])]
    #[IsGranted('edit_doss', subject: 'dossier')]
    public function addDocumentConsulte(Request $request, Dossier $dossier, #[MapEntity(id: 'idDocumentConsultable')] ListeDocumentConsulte $documentConsultable): Response
    {
        $documentConsulte = $this->entityManager->getRepository(DossierDocumentConsulte::class)->findOneBy([
            'dossier' => $dossier,
            'document' => (string) $documentConsultable->getId(),
        ]);
        if (!$documentConsulte instanceof DossierDocumentConsulte) {
            $documentConsulte = new DossierDocumentConsulte();
            $documentConsulte->setDossier($dossier);
            $documentConsulte->setDocument((string) $documentConsultable->getId());
            $documentConsulte->setConsulte(true);
            if ($dossier->getNature() instanceof DossierNatureListe) {
                $documentConsulte->setNature($dossier->getNature());
            }
        }

        $form = $this->namedForm('doc_consulte_'.$documentConsultable->getId(), DossierDocumentConsulteType::class, $documentConsulte, 'dossier_documents_consultes_add', ['id' => $dossier->getId(), 'idDocumentConsultable' => $documentConsultable->getId()]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($documentConsulte);
            $this->entityManager->flush();

            $this->addFlash('success', 'Le document consulté a été ajouté avec succès.');

            return $this->redirectToRoute('dossier_documents_consultes', ['id' => $dossier->getId(), '_fragment' => 'row_doc_consulte_'.$documentConsultable->getId()]);
        }

        return $this->renderList($dossier, $form);
    }

    #[Route(path: '/dossier/{id}/documents-consultes/{idDocumentConsulte}/supprimer', name: 'dossier_documents_consultes_delete', requirements: ['id' => '\d+', 'idDocumentConsulte' => '\d+'], methods: ['DELETE'], options: ['_dossier_lateral_nav' => false])]
    #[IsGranted('edit_doss', subject: 'dossier')]
    public function deleteDocumentConsulte(Request $request, Dossier $dossier, #[MapEntity(id: 'idDocumentConsulte')] DossierDocumentConsulte $documentConsulte): Response
    {
        if ($documentConsulte->getDossier() !== $dossier) {
            throw $this->createAccessDeniedException('Ce document ne fait pas partie de ce dossier.');
        }

        $token = $request->request->get('token');
        if (!is_string($token) || !$this->isCsrfTokenValid('delete_document', $token)) {
            throw $this->createAccessDeniedException('Token CSRF non valide.');
        }

        $dossier->removeDocumentsConsulte($documentConsulte);
        $this->entityManager->flush();

        $this->addFlash('success', 'Le document consulté a été supprimé avec succès.');

        return $this->redirectToRoute('dossier_documents_consultes', ['id' => $dossier->getId()]);
    }

    #[Route(path: '/dossier/{id}/documents-consultes/{idDocumentConsulte}/modifier', name: 'dossier_documents_consultes_edit', requirements: ['id' => '\d+', 'idDocumentConsulte' => '\d+'], methods: ['POST'])]
    #[IsGranted('edit_doss', subject: 'dossier')]
    public function editDocumentConsulte(Request $request, Dossier $dossier, #[MapEntity(id: 'idDocumentConsulte')] DossierDocumentConsulte $documentConsulte): Response
    {
        if ($documentConsulte->getDossier() !== $dossier) {
            throw $this->createAccessDeniedException('Ce document ne fait pas partie de ce dossier.');
        }

        $form = $this->namedForm('doc_consulte_'.$documentConsulte->getDocument(), DossierDocumentConsulteType::class, $documentConsulte, 'dossier_documents_consultes_edit', ['id' => $dossier->getId(), 'idDocumentConsulte' => $documentConsulte->getId()]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            $this->addFlash('success', 'Le document consulté a été modifié avec succès.');

            return $this->redirectToRoute('dossier_documents_consultes', ['id' => $dossier->getId(), '_fragment' => 'row_doc_consulte_'.$documentConsulte->getDocument()]);
        }

        return $this->renderList($dossier, $form);
    }

    #[Route(path: '/dossier/{id}/documents-ajoutes/{idDocumentAjoute}/supprimer', name: 'dossier_documents_ajoutes_delete', requirements: ['id' => '\d+', 'idDocumentAjoute' => '\d+'], methods: ['DELETE'], options: ['_dossier_lateral_nav' => false])]
    #[IsGranted('edit_doss', subject: 'dossier')]
    public function deleteDocumentAjoute(Request $request, Dossier $dossier, #[MapEntity(id: 'idDocumentAjoute')] ListeDocumentAjoute $documentAjoute): Response
    {
        if ($documentAjoute->getDossier() !== $dossier) {
            throw $this->createAccessDeniedException('Ce document ne fait pas partie de ce dossier.');
        }

        $token = $request->request->get('token');
        if (!is_string($token) || !$this->isCsrfTokenValid('delete_document', $token)) {
            throw $this->createAccessDeniedException('Token CSRF non valide.');
        }

        $dossier->removeDocumentsAjoute($documentAjoute);
        $this->entityManager->flush();

        $this->addFlash('success', 'Le document a été supprimé avec succès.');

        return $this->redirectToRoute('dossier_documents_consultes', ['id' => $dossier->getId()]);
    }

    #[Route(path: '/dossier/{id}/documents-ajoutes/ajouter', name: 'dossier_documents_ajoutes_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[Route(path: '/dossier/{id}/documents-ajoutes/{idDocumentAjoute}/modifier', name: 'dossier_documents_ajoutes_edit', requirements: ['id' => '\d+', 'idDocumentAjoute' => '\d+'], methods: ['POST'])]
    #[IsGranted('edit_doss', subject: 'dossier')]
    public function editDocumentAjoute(Request $request, Dossier $dossier, #[MapEntity(id: 'idDocumentAjoute')] ?ListeDocumentAjoute $documentAjoute = null): Response
    {
        $isNew = !$documentAjoute instanceof ListeDocumentAjoute;

        if ($isNew) {
            $documentAjoute = new ListeDocumentAjoute();
            $documentAjoute->setDossier($dossier);
            if ($dossier->getNature() instanceof DossierNatureListe) {
                $documentAjoute->setNature($dossier->getNature());
            }

            $this->entityManager->persist($documentAjoute);
        } elseif ($documentAjoute->getDossier() !== $dossier) {
            throw $this->createAccessDeniedException('Ce document ne fait pas partie de ce dossier.');
        }

        $name = 'doc_ajoute_'.($isNew ? 'new' : $documentAjoute->getId());
        $form = $this->namedForm($name, ListeDocumentAjouteType::class, $documentAjoute, $isNew ? 'dossier_documents_ajoutes_add' : 'dossier_documents_ajoutes_edit', $isNew ? ['id' => $dossier->getId()] : ['id' => $dossier->getId(), 'idDocumentAjoute' => $documentAjoute->getId()]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            $this->addFlash('success', $isNew ? 'Le document a été ajouté avec succès.' : 'Le document a été modifié avec succès.');

            return $this->redirectToRoute('dossier_documents_consultes', ['id' => $dossier->getId(), '_fragment' => 'row_doc_ajoute_'.$documentAjoute->getId()]);
        }

        return $this->renderList($dossier, $form);
    }
}
