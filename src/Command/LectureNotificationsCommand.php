<?php

declare(strict_types=1);

namespace App\Command;

use App\Enum\Platau\TypeEvenement;
use App\Enum\Platau\TypeObjetMetier;
use App\Platau\ConsultationImporter;
use App\Platau\DocumentNotification;
use App\Platau\HttpNotificationReader;
use App\Platau\PieceReception;
use App\Platau\PlatauConsole;
use App\Platau\PlatauException;
use App\Platau\ReceptionException;
use App\Platau\ReceptionReader;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'platau:lecture-notifications',
    description: "Lit les notifications qui n'ont pas encore été consommées.",
    aliases: ['lecture-notifications'],
)]
final readonly class LectureNotificationsCommand
{
    public function __construct(
        private HttpNotificationReader $notifications,
        private ReceptionReader $reception,
        private ConsultationImporter $importer,
        private PieceReception $pieces,
        private DocumentNotification $documents,
    ) {
    }

    public function __invoke(
        OutputInterface $output,
        #[Option(description: 'Offset à partir duquel on récupère les notifications')]
        ?string $offset = null,
    ): int {
        $cursor = null === $offset ? null : filter_var($offset, \FILTER_VALIDATE_INT);
        if (false === $cursor) {
            throw new \InvalidArgumentException(sprintf("La valeur de l'option offset doit être un entier. \"%s\" donné.", $offset));
        }

        $this->importer->requireCreator();
        PlatauConsole::write($output, 'Lecture des nouvelles notifications ...');
        // Sans offset, la lecture consomme le lot pour l'acteur.
        $batch = $this->notifications->batch($cursor);

        if ([] === $batch) {
            PlatauConsole::write($output, 'Aucune nouvelle notification.');
        }

        foreach ($batch as $row) {
            $this->process($row, $output);
        }

        return Command::SUCCESS;
    }

    private function process(mixed $row, OutputInterface $output): void
    {
        $offset = is_array($row) && is_int($row['offset'] ?? null) ? (string) $row['offset'] : 'inconnu';
        $prefix = sprintf('[Offset: %s] ', $offset);
        if (!is_array($row) || !is_int($row['idTypeObjetMetier'] ?? null) || !is_int($row['idTypeEvenement'] ?? null)) {
            PlatauConsole::write($output, $prefix.'Notification incorrecte.');

            return;
        }

        $id = $row['idElementConcerne'] ?? null;
        if (!is_string($id) || '' === trim($id)) {
            $message = TypeObjetMetier::CONSULTATION->value === $row['idTypeObjetMetier'] && TypeEvenement::CONSULTATION_VERSEE->value === $row['idTypeEvenement']
                ? 'Identifiant de consultation manquant ou incorrect.' : 'Notification incorrecte.';
            PlatauConsole::write($output, $prefix.$message);

            return;
        }

        try {
            $objet = $this->notifications->nomenclature('TYPE_OBJET_METIER', $row['idTypeObjetMetier']);
            $evenement = $this->notifications->nomenclature('TYPE_EVENEMENT', $row['idTypeEvenement']);
        } catch (\Throwable $throwable) {
            PlatauConsole::write($output, $prefix.$throwable->getMessage());

            return;
        }

        $pieceNotifiee = TypeObjetMetier::PIECE->value === $row['idTypeObjetMetier'] && in_array($row['idTypeEvenement'], [TypeEvenement::PIECE_COMPLEMENTAIRE->value, TypeEvenement::PIECE_MODIFICATIVE->value, TypeEvenement::PIECE_INITIALE->value], true);
        $documentNotifie = TypeObjetMetier::DOCUMENT->value === $row['idTypeObjetMetier'] && in_array($row['idTypeEvenement'], [TypeEvenement::DOCUMENT_SUCCES->value, TypeEvenement::DOCUMENT_ECHEC->value], true);
        if (!$pieceNotifiee && !$documentNotifie && (TypeObjetMetier::CONSULTATION->value !== $row['idTypeObjetMetier'] || TypeEvenement::CONSULTATION_VERSEE->value !== $row['idTypeEvenement'])) {
            $libelle = in_array($row['idTypeObjetMetier'], [TypeObjetMetier::PIECE->value, TypeObjetMetier::CONSULTATION->value, TypeObjetMetier::DOCUMENT->value], true) ? $objet.' - '.$evenement : $objet;
            PlatauConsole::write($output, sprintf("La notification %s pour l'élément d'identifiant %s n'est pas prise en compte par la passerelle actuellement", $libelle, $id));

            return;
        }

        PlatauConsole::write($output, sprintf("Traitement de la notification %s - %s pour l'élément d'identifiant %s", $objet, $evenement, $id));
        if ($documentNotifie) {
            try {
                PlatauConsole::write($output, $prefix.$this->documents->process($id, TypeEvenement::DOCUMENT_SUCCES->value === $row['idTypeEvenement'], $row['txErreur'] ?? null));
            } catch (\Exception) {
                PlatauConsole::write($output, $prefix.sprintf('Impossible de mettre à jour le statut du document %s.', $id));
            }

            return;
        }

        $idDossier = $row['idDossier'] ?? null;
        if ($pieceNotifiee) {
            try {
                $this->pieces->notified($this->dossierId($idDossier), $id);
            } catch (\Throwable $throwable) {
                $this->pieceError($output, $prefix, $throwable);
            }

            return;
        }

        try {
            if ($this->importer->exists($id)) {
                PlatauConsole::write($output, sprintf('Consultation %s déjà existante dans Prevarisc', $id));

                return;
            }

            $dossier = $this->reception->dossier($id);

            $serviceInstructeur = $this->notifications->actorDesignation($dossier->idServiceInstructeur);
            $serviceConsultant = $this->notifications->actorDesignation($dossier->consultation->idServiceConsultant);
            $localId = $this->importer->import($dossier, $serviceConsultant, $serviceInstructeur);

            $this->importer->markAwaiting($id);
            PlatauConsole::write($output, sprintf('Consultation %s récupérée et stockée dans Prevarisc !', $id));
        } catch (\Throwable $throwable) {
            PlatauConsole::write($output, $prefix.'Problème lors du traitement de la consultation : '.$throwable->getMessage());

            return;
        }

        try {
            $idDossier = $this->dossierId($idDossier);
            if ('' !== trim($dossier->idDossier ?? '') && $dossier->idDossier !== $idDossier) {
                throw new ReceptionException('Le dossier de la consultation ne correspond pas à celui de la notification.');
            }

            foreach ($this->pieces->initial($idDossier, $localId) as $diagnostic) {
                PlatauConsole::write($output, $prefix.$diagnostic);
            }
        } catch (\Throwable $throwable) {
            $this->pieceError($output, $prefix, $throwable);
        }
    }

    private function dossierId(mixed $id): string
    {
        if (!is_string($id) || '' === trim($id) || in_array($id, ['.', '..'], true)) {
            throw new ReceptionException('Identifiant de dossier manquant ou incorrect.');
        }

        return $id;
    }

    private function pieceError(OutputInterface $output, string $prefix, \Throwable $exception): void
    {
        $diagnostic = $exception instanceof ReceptionException || $exception instanceof PlatauException ? $exception->getMessage() : 'import impossible.';
        PlatauConsole::write($output, $prefix.'Problème lors du traitement des pièces : '.$diagnostic);
    }
}
