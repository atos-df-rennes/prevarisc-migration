<?php

namespace App\Controller\Etablissement;

use App\Controller\Contract\EtablissementLateralNavigationInterface;
use App\Entity\Etablissement;
use App\Service\EtablissementPieceJointeService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class EtablissementPiecesJointesController extends AbstractController implements EtablissementLateralNavigationInterface
{
    public function __construct(private readonly LoggerInterface $pieceJointeLogger, private readonly EtablissementPieceJointeService $etablissementPieceJointeService)
    {
    }

    #[Route(path: '/etablissement/{id}/pieces-jointes', name: 'etablissement_pieces_jointes')]
    #[IsGranted('view_ets', subject: 'etablissement')]
    public function piecesJointes(Etablissement $etablissement): Response
    {
        $image_pjs = $this->etablissementPieceJointeService->getPJImages($etablissement->getId());
        $doc_pjs = $this->etablissementPieceJointeService->getAutresPJs($etablissement->getId());

        return $this->render('etablissement/pieces_jointes.html.twig', [
            'image_pjs' => $image_pjs,
            'doc_pjs' => $doc_pjs,
            'etablissement' => $etablissement,
        ]);
    }

    /**
     * Affiche la liste de gestion des pièces jointes d'un établissement.
     */
    #[Route(path: '/etablissement/{id}/pieces-jointes/modifier', name: 'etablissement_pieces_jointes_modifier', methods: ['GET'])]
    #[IsGranted('edit_ets', subject: 'etablissement')]
    public function editPiecesJointes(Etablissement $etablissement): Response
    {
        $image_pjs = $this->etablissementPieceJointeService->getPJImages($etablissement->getId());
        $doc_pjs = $this->etablissementPieceJointeService->getAutresPJs($etablissement->getId());

        return $this->render('etablissement/edit_pieces_jointes.html.twig', [
            'image_pjs' => $image_pjs,
            'doc_pjs' => $doc_pjs,
            'etablissement' => $etablissement,
        ]);
    }

    /**
     * Affiche le formulaire modal d'ajout de pièce jointe (chargé via AJAX).
     */
    #[Route(path: '/etablissement/{id}/pieces-jointes/ajouter/formulaire', name: 'etablissement_pieces_jointes_ajouter_formulaire', methods: ['GET'], defaults: ['_etablissement_lateral_nav' => false])]
    #[IsGranted('edit_ets', subject: 'etablissement')]
    public function addPieceJointeForm(Etablissement $etablissement): Response
    {
        return $this->render('etablissement/add_piece_jointe.html.twig', [
            'etablissement' => $etablissement,
        ]);
    }

    /**
     * Traite l'ajout d'une pièce jointe à un établissement (formulaire modal ou Dropzone).
     */
    #[Route(path: '/etablissement/{id}/pieces-jointes/ajouter', name: 'etablissement_pieces_jointes_ajouter', methods: ['POST'], defaults: ['_etablissement_lateral_nav' => false])]
    #[IsGranted('edit_ets', subject: 'etablissement')]
    public function addPieceJointe(Etablissement $etablissement, Request $request): Response
    {
        $rawToken = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('add_pj_etablissement', is_string($rawToken) ? $rawToken : null)) {
            $this->addFlash('danger', 'Token de sécurité invalide. Veuillez réessayer.');

            return $this->redirectToRoute('etablissement_pieces_jointes_modifier', ['id' => $etablissement->getId()]);
        }

        $file = $request->files->get('file');

        if (!$file instanceof UploadedFile) {
            $this->addFlash('danger', 'Aucun fichier reçu. Veuillez réessayer.');

            return $this->redirectToRoute('etablissement_pieces_jointes_modifier', ['id' => $etablissement->getId()]);
        }

        $nameParam = $request->request->get('name', '');
        $name = is_string($nameParam) ? $nameParam : '';
        $descriptionParam = $request->request->get('description', '');
        $description = is_string($descriptionParam) ? $descriptionParam : '';
        $miseEnAvantParam = $request->request->get('mise_en_avant', 0);
        $mise_en_avant = is_numeric($miseEnAvantParam) ? (int) $miseEnAvantParam : 0;

        try {
            $this->etablissementPieceJointeService->addPJ($etablissement, $file, $name, $description, $mise_en_avant);
            $this->addFlash('success', 'La pièce jointe a bien été ajoutée.');
        } catch (\Exception $exception) {
            $this->pieceJointeLogger->error("Erreur lors de l'ajout d'une pièce jointe", [
                'etablissement_id' => $etablissement->getId(),
                'error' => $exception->getMessage(),
            ]);
            $this->addFlash('danger', "La pièce jointe n'a pas été ajoutée. Veuillez réessayer.");
        }

        if ($request->isXmlHttpRequest()) {
            return new Response('', Response::HTTP_OK);
        }

        return $this->redirectToRoute('etablissement_pieces_jointes_modifier', ['id' => $etablissement->getId()]);
    }

    /**
     * Supprime une pièce jointe d'un établissement.
     */
    #[Route(path: '/etablissement/{id}/pieces-jointes/supprimer', name: 'etablissement_pieces_jointes_supprimer', methods: ['POST'], defaults: ['_etablissement_lateral_nav' => false])]
    #[IsGranted('edit_ets', subject: 'etablissement')]
    public function deletePieceJointe(Etablissement $etablissement, Request $request): Response
    {
        $idPj = $request->request->getInt('id_pj');

        $rawToken = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete_pj_'.$idPj, is_string($rawToken) ? $rawToken : null)) {
            $this->addFlash('danger', 'Token de sécurité invalide. Veuillez réessayer.');

            return $this->redirectToRoute('etablissement_pieces_jointes_modifier', ['id' => $etablissement->getId()]);
        }

        try {
            $this->etablissementPieceJointeService->deletePJ($etablissement, $idPj);
            $this->addFlash('success', 'La pièce jointe a bien été supprimée.');
        } catch (\Exception) {
            $this->addFlash('danger', "La pièce jointe n'a pas été supprimée. Veuillez réessayer.");
        }

        return $this->redirectToRoute('etablissement_pieces_jointes_modifier', ['id' => $etablissement->getId()]);
    }
}
