<?php

namespace App\Controller\Dossier;

use App\Controller\Contract\DossierLateralNavigationInterface;
use App\Entity\Dossier;
use App\Entity\DossierPieceJointe;
use App\Entity\PieceJointe;
use App\Entity\PlatauConsultation;
use App\Entity\Utilisateur;
use App\Enum\PieceJointeStatutEnum;
use App\Form\PieceJointeType;
use App\Repository\DossierPieceJointeRepository;
use App\Repository\PieceJointeStatutRepository;
use App\Security\Voter\DossierPieceJointeVoter;
use App\Service\DataStore\DataStore;
use App\Service\NotificationService;
use App\Utils\File;
use App\Utils\PathNormalizer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Port direct de PieceJointeController (type=dossier) et DossierController (pieceJointeAction, getZipAllPjAction).
 */
final class DossierPiecesJointesController extends AbstractController implements DossierLateralNavigationInterface
{
    private const array FORBIDDEN_EXTENSIONS = ['.php', '.php4', '.php5', '.sh', '.ksh', '.csh'];

    public function __construct(private readonly DataStore $dataStore, private readonly DossierPieceJointeRepository $dossierPieceJointeRepository, private readonly PieceJointeStatutRepository $pieceJointeStatutRepository, private readonly EntityManagerInterface $entityManager, private readonly NotificationService $notificationService, private readonly ValidatorInterface $validator, private readonly Filesystem $filesystem, private readonly string $realDataPath, private readonly LoggerInterface $logger)
    {
    }

    /**
     * Résout le chemin physique d'une pièce jointe selon que le dossier est Platau ou non.
     *
     * @param bool $createDir Créer le répertoire si inexistant (utile à l'upload)
     */
    private function resolvePjFilePath(PieceJointe $pj, Dossier $dossier, bool $createDir = false): string
    {
        if ($dossier->getConsultationPlatau() instanceof PlatauConsultation) {
            $path = PathNormalizer::join($this->realDataPath, 'uploads/pieces-jointes', $pj->getId().$pj->getExtension());
            if ($createDir) {
                $this->filesystem->mkdir(dirname($path));
            }

            return $path;
        }

        return $this->dataStore->getFilePath($pj, 'dossier', (int) $dossier->getId(), $createDir);
    }

    private function denyIfLocked(Dossier $dossier): void
    {
        if ($dossier->hasVerrou()) {
            throw $this->createAccessDeniedException('Ce dossier est verrouillé.');
        }
    }

    /**
     * Liste des pièces jointes d'un dossier.
     *
     * Port direct de PieceJointeController::indexAction() (type=dossier).
     */
    #[Route(path: '/dossier/{id}/pieces-jointes', name: 'dossier_pieces_jointes', methods: ['GET'])]
    #[IsGranted('view_doss', subject: 'dossier')]
    #[IsGranted('modification_odj')]
    public function index(Dossier $dossier): Response
    {
        $dossierPjs = $this->dossierPieceJointeRepository->findAllByDossier((int) $dossier->getId());

        /** @var Utilisateur $user */
        $user = $this->getUser();
        $lastVisit = $this->notificationService->getLastVisitDate($user, NotificationService::PIECES_DOSSIER_NAMESPACE);

        $isPlatau = $dossier->getConsultationPlatau() instanceof PlatauConsultation;

        $listePj = [];
        foreach ($dossierPjs as $dpj) {
            $pj = $dpj->getPieceJointe();
            if (null === $pj) {
                continue;
            }

            $filePath = $this->resolvePjFilePath($pj, $dossier);
            if (!is_readable($filePath)) {
                continue;
            }

            $dateNotif = $pj->getDateNotification();
            $isNew = $isPlatau && null !== $dateNotif && $dateNotif > $lastVisit;

            $listePj[] = [
                'dpj' => $dpj,
                'isNew' => $isNew,
            ];
        }

        $this->notificationService->setLastVisitDate($user, NotificationService::PIECES_DOSSIER_NAMESPACE);

        return $this->render('dossier/pieces_jointes/index.html.twig', [
            'dossier' => $dossier,
            'listePj' => $listePj,
            'isPlatau' => $isPlatau,
            'verrou' => $dossier->hasVerrou(),
            'displayDownloadButton' => [] !== $listePj,
        ]);
    }

    /**
     * Formulaire d'ajout de pièce jointe (fragment AJAX, sans layout).
     *
     * Port direct de PieceJointeController::formAction() (type=dossier).
     */
    #[Route(path: '/dossier/{id}/pieces-jointes/formulaire', name: 'dossier_pieces_jointes_form', methods: ['GET'], defaults: ['_dossier_lateral_nav' => false])]
    #[IsGranted('view_doss', subject: 'dossier')]
    #[IsGranted('modification_odj')]
    public function form(Dossier $dossier): Response
    {
        $this->denyIfLocked($dossier);

        return $this->render('dossier/pieces_jointes/form.html.twig', [
            'dossier' => $dossier,
        ]);
    }

    /**
     * Ajout d'une pièce jointe (POST AJAX, upload fichier).
     *
     * Port direct de PieceJointeController::addAction() (type=dossier).
     */
    #[Route(path: '/dossier/{id}/pieces-jointes/ajouter', name: 'dossier_pieces_jointes_add', methods: ['POST'], defaults: ['_dossier_lateral_nav' => false])]
    #[IsGranted('view_doss', subject: 'dossier')]
    #[IsGranted('modification_odj')]
    public function add(Dossier $dossier, Request $request): JsonResponse
    {
        if ($dossier->hasVerrou()) {
            $this->logger->warning("Ajout d'une pièce jointe refusé : le dossier est verrouillé.", [
                'dossierId' => $dossier->getId(),
            ]);

            throw $this->createAccessDeniedException('Ce dossier est verrouillé.');
        }

        $rawCsrfAdd = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('dossier_pj_add', is_string($rawCsrfAdd) ? $rawCsrfAdd : null)) {
            $this->logger->warning("Ajout d'une pièce jointe refusé : token CSRF invalide.", [
                'dossierId' => $dossier->getId(),
            ]);

            return $this->json(['success' => false, 'message' => 'Token CSRF invalide.'], 403);
        }

        $file = $request->files->get('fichier');
        if (null === $file) {
            return $this->json([
                'success' => false,
                'message' => 'Aucun fichier reçu. Veuillez contacter votre service informatique.',
            ], 400);
        }

        /** @var UploadedFile $file */
        $violations = $this->validator->validate($file, [
            new Assert\Callback(function (UploadedFile $uploadedFile, ExecutionContextInterface $context): void {
                $ext = $uploadedFile->getClientOriginalExtension();
                if ('' === $ext) {
                    $context->buildViolation('Les fichiers sans extension ne sont pas autorisés.')->addViolation();

                    return;
                }

                if (in_array('.'.strtolower($ext), self::FORBIDDEN_EXTENSIONS, true)) {
                    $context->buildViolation("Ce type de fichier n'est pas autorisé en upload")->addViolation();
                }
            }),
        ]);

        if (count($violations) > 0) {
            $firstViolation = $violations[0];
            $message = null !== $firstViolation ? (string) $firstViolation->getMessage() : 'Fichier invalide.';

            return $this->json(['success' => false, 'message' => $message], 400);
        }

        $extension = '.'.strtolower($file->getClientOriginalExtension());

        $nomFichierRaw = $request->request->get('nomFichier', '');
        $nomFichier = is_string($nomFichierRaw) ? $nomFichierRaw : '';
        $nom = ('' !== $nomFichier)
            ? $nomFichier
            : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        $pj = new PieceJointe();
        $pj->setNom($nom);
        $pj->setExtension($extension);

        $descriptionRaw = $request->request->get('descriptionFichier');
        $pj->setDescription(is_string($descriptionRaw) && '' !== $descriptionRaw ? $descriptionRaw : null);
        $pj->setDate(new \DateTime('today'));

        // Statut par défaut : 'not_exported' (parité avec le DEFAULT 1 en base de données)
        $statutNotExported = $this->pieceJointeStatutRepository->findOneBy(['nomStatut' => PieceJointeStatutEnum::NonEnvoye->value]);
        if (null !== $statutNotExported) {
            $pj->setStatut($statutNotExported);
        }

        $this->entityManager->persist($pj);
        $this->entityManager->flush();

        $destPath = $this->resolvePjFilePath($pj, $dossier, true);

        try {
            $file->move(dirname($destPath), basename($destPath));
        } catch (\Exception $exception) {
            $this->logger->error("Erreur lors du déplacement d'une pièce jointe de dossier.", [
                'dossierId' => $dossier->getId(),
                'pieceJointeId' => $pj->getId(),
                'exception' => $exception,
            ]);

            $this->entityManager->remove($pj);
            $this->entityManager->flush();

            return $this->json([
                'success' => false,
                'message' => 'Impossible de charger la pièce jointe. Veuillez contacter votre service informatique.',
            ], 500);
        }

        $dpj = new DossierPieceJointe();
        $dpj->setPieceJointe($pj);
        $dpj->setDossier($dossier);
        $dpj->setPieceJointeCommission(false);

        $this->entityManager->persist($dpj);

        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'id' => $pj->getId(),
            'extension' => $pj->getExtension(),
        ]);
    }

    /**
     * Téléchargement d'une pièce jointe de dossier.
     *
     * Port direct de PieceJointeController::getAction() (type=dossier).
     */
    #[Route(path: '/dossier/{id}/pieces-jointes/{idpj}/telecharger', name: 'dossier_pieces_jointes_get', methods: ['GET'], requirements: ['idpj' => '\d+'])]
    #[IsGranted('view_doss', subject: 'dossier')]
    public function download(Dossier $dossier, #[MapEntity(id: 'idpj')] PieceJointe $pj): BinaryFileResponse
    {
        $dpj = $this->dossierPieceJointeRepository->findOneBy([
            'pieceJointe' => $pj,
            'dossier' => $dossier,
        ]);
        if (null === $dpj) {
            throw $this->createNotFoundException('Pièce jointe non rattachée à ce dossier.');
        }

        $filePath = $this->resolvePjFilePath($pj, $dossier);
        if (!is_readable($filePath)) {
            throw $this->createNotFoundException('Fichier introuvable ou illisible.');
        }

        $response = new BinaryFileResponse($filePath);
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            File::sanitizeForContentDisposition(
                $this->dataStore->getFormattedFilename($pj, 'dossier', (int) $dossier->getId())
                ?? $pj->getNom().$pj->getExtension()
            )
        );

        return $response;
    }

    /**
     * Modification d'une pièce jointe de dossier (nom et description).
     */
    #[Route(path: '/dossier/{id}/pieces-jointes/{idpj}/modifier', name: 'dossier_pieces_jointes_edit', methods: ['GET', 'POST'], requirements: ['idpj' => '\d+'])]
    #[IsGranted('edit_doss', subject: 'dossier')]
    public function edit(Dossier $dossier, #[MapEntity(id: 'idpj')] PieceJointe $pj, Request $request): Response
    {
        $dpj = $this->dossierPieceJointeRepository->findOneBy([
            'pieceJointe' => $pj,
            'dossier' => $dossier,
        ]);
        if (null === $dpj) {
            throw $this->createNotFoundException('Pièce jointe non rattachée à ce dossier.');
        }

        $this->denyAccessUnlessGranted(DossierPieceJointeVoter::MODIFICATION, $dpj);

        $form = $this->createForm(PieceJointeType::class, $pj, [
            'action' => $this->generateUrl('dossier_pieces_jointes_edit', ['id' => $dossier->getId(), 'idpj' => $pj->getId()]),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            $this->addFlash('success', 'La pièce jointe a bien été modifiée.');

            return $this->redirectToRoute('dossier_pieces_jointes', ['id' => $dossier->getId()]);
        }

        return $this->render('dossier/pieces_jointes/edit.html.twig', [
            'dossier' => $dossier,
            'pj' => $pj,
            'form' => $form,
        ]);
    }

    /**
     * Suppression d'une pièce jointe de dossier (POST AJAX).
     *
     * Port direct de PieceJointeController::deleteAction() (type=dossier).
     */
    #[Route(path: '/dossier/{id}/pieces-jointes/{idpj}/supprimer', name: 'dossier_pieces_jointes_delete', methods: ['POST'], requirements: ['idpj' => '\d+'], defaults: ['_dossier_lateral_nav' => false])]
    #[IsGranted('view_doss', subject: 'dossier')]
    #[IsGranted('modification_odj')]
    public function delete(Dossier $dossier, #[MapEntity(id: 'idpj')] PieceJointe $pj, Request $request): JsonResponse
    {
        $this->denyIfLocked($dossier);

        $rawTokenDelete = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('dossier_pj_delete_'.$pj->getId(), is_string($rawTokenDelete) ? $rawTokenDelete : null)) {
            return $this->json(['error' => 'Token CSRF invalide.'], 403);
        }

        $dpj = $this->dossierPieceJointeRepository->findOneBy([
            'pieceJointe' => $pj,
            'dossier' => $dossier,
        ]);
        if (null === $dpj) {
            return $this->json(['error' => 'Pièce jointe non rattachée à ce dossier.'], 404);
        }

        if (!$this->isGranted(DossierPieceJointeVoter::SUPPRESSION, $dpj)) {
            return $this->json([
                'error' => "Impossible de supprimer une pièce jointe en cours de traitement Plat'AU.",
            ], 403);
        }

        $filePath = $this->resolvePjFilePath($pj, $dossier);

        $this->entityManager->remove($dpj);
        $this->entityManager->remove($pj);
        $this->entityManager->flush();

        $this->filesystem->remove($filePath);

        return $this->json(['success' => true]);
    }

    /**
     * Vérifie qu'une pièce jointe existe physiquement après upload (POST AJAX).
     *
     * Port direct de PieceJointeController::checkAction() (type=dossier).
     */
    #[Route(path: '/dossier/{id}/pieces-jointes/{idpj}/verifier', name: 'dossier_pieces_jointes_check', methods: ['POST'], requirements: ['idpj' => '\d+'], defaults: ['_dossier_lateral_nav' => false])]
    #[IsGranted('view_doss', subject: 'dossier')]
    #[IsGranted('modification_odj')]
    public function check(Dossier $dossier, #[MapEntity(id: 'idpj')] PieceJointe $pj, Request $request): JsonResponse
    {
        $this->denyIfLocked($dossier);

        $rawToken = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('dossier_pj_add', is_string($rawToken) ? $rawToken : null)) {
            return $this->json(['exists' => false]);
        }

        $dpj = $this->dossierPieceJointeRepository->findOneBy([
            'pieceJointe' => $pj,
            'dossier' => $dossier,
        ]);
        if (null === $dpj) {
            return $this->json(['exists' => false]);
        }

        $filePath = $this->resolvePjFilePath($pj, $dossier);
        if (!file_exists($filePath)) {
            return $this->json(['exists' => false]);
        }

        $html = $this->renderView('dossier/pieces_jointes/_piece_jointe_row.html.twig', [
            'dpj' => $dpj,
            'isNew' => false,
            'isPlatau' => $dossier->getConsultationPlatau() instanceof PlatauConsultation,
            'verrou' => $dossier->hasVerrou(),
            'dossier' => $dossier,
        ]);

        return $this->json(['exists' => true, 'html' => $html]);
    }

    /**
     * Téléchargement de toutes les pièces jointes d'un dossier en ZIP.
     *
     * Port direct de DossierController::getZipAllPjAction().
     */
    #[Route(path: '/dossier/{id}/pieces-jointes/telecharger-tout', name: 'dossier_pieces_jointes_zip', methods: ['GET'])]
    #[IsGranted('view_doss', subject: 'dossier')]
    public function downloadZip(Dossier $dossier): Response
    {
        $dossierPjs = $this->dossierPieceJointeRepository->findAllByDossier((int) $dossier->getId());

        $fichiers = [];
        foreach ($dossierPjs as $dpj) {
            $pj = $dpj->getPieceJointe();
            if (null === $pj) {
                continue;
            }

            $pjPath = $this->resolvePjFilePath($pj, $dossier);
            if (!is_readable($pjPath)) {
                continue;
            }

            $fichiers[] = [
                'path' => $pjPath,
                'name' => File::sanitizeForContentDisposition(
                    $this->dataStore->getFormattedFilename($pj, 'dossier', (int) $dossier->getId())
                    ?? $pj->getNom().$pj->getExtension()
                ),
            ];
        }

        if ([] === $fichiers) {
            $this->addFlash('danger', 'Aucune pièce jointe disponible au téléchargement.');

            return $this->redirectToRoute('dossier_pieces_jointes', ['id' => $dossier->getId()]);
        }

        $zipPath = tempnam(sys_get_temp_dir(), $dossier->getId().'_pj_');
        if (false === $zipPath) {
            $this->addFlash('danger', "Impossible de créer l'archive ZIP. Veuillez contacter votre service informatique.");

            return $this->redirectToRoute('dossier_pieces_jointes', ['id' => $dossier->getId()]);
        }

        $zip = new \ZipArchive();
        if (true !== $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE)) {
            $this->addFlash('danger', "Impossible de créer l'archive ZIP. Veuillez contacter votre service informatique.");

            return $this->redirectToRoute('dossier_pieces_jointes', ['id' => $dossier->getId()]);
        }

        foreach ($fichiers as $fichier) {
            $zip->addFile($fichier['path'], $fichier['name']);
        }

        $zip->close();

        $response = new BinaryFileResponse($zipPath);
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $dossier->getId().'_pj.zip'
        );
        $response->deleteFileAfterSend(true);

        return $response;
    }

    /**
     * Renvoi d'une pièce jointe vers Plat'AU (POST AJAX).
     *
     * Port direct de PieceJointeController::retryExportPlatauAction().
     */
    #[Route(path: '/dossier/{id}/pieces-jointes/{idpj}/renvoyer-platau', name: 'dossier_pieces_jointes_retry_platau', methods: ['POST'], requirements: ['idpj' => '\d+'], defaults: ['_dossier_lateral_nav' => false])]
    #[IsGranted('edit_doss', subject: 'dossier')]
    public function retryExportPlatau(Dossier $dossier, #[MapEntity(id: 'idpj')] PieceJointe $pj, Request $request): JsonResponse
    {
        $rawTokenRetry = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('dossier_pj_retry_'.$pj->getId(), is_string($rawTokenRetry) ? $rawTokenRetry : null)) {
            return $this->json(['error' => 'Token CSRF invalide.'], 403);
        }

        $dpj = $this->dossierPieceJointeRepository->findOneBy([
            'pieceJointe' => $pj,
            'dossier' => $dossier,
        ]);
        if (null === $dpj) {
            return $this->json(['error' => 'Pièce jointe non rattachée à ce dossier.'], 404);
        }

        $statut = $this->pieceJointeStatutRepository->findOneBy(['nomStatut' => PieceJointeStatutEnum::EnAttenteEnvoi->value]);
        if (null === $statut) {
            return $this->json(['error' => sprintf("Statut '%s' introuvable.", PieceJointeStatutEnum::EnAttenteEnvoi->value)], 500);
        }

        $pj->setStatut($statut);
        $pj->setMessageErreur(null);

        $this->entityManager->flush();

        return $this->json(['success' => true, 'statut' => $statut->getNomLisible()]);
    }
}
