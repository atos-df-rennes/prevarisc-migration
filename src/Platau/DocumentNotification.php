<?php

declare(strict_types=1);

namespace App\Platau;

use App\Enum\PieceJointeStatutEnum as Status;
use App\Enum\PlatauStatutAvisEnum as Avis;
use App\Enum\PlatauStatutPecEnum as Pec;
use Doctrine\DBAL\Connection;

final readonly class DocumentNotification
{
    public function __construct(private Connection $db)
    {
    }

    public function process(string $document, bool $success, mixed $error): string
    {
        return $this->db->transactional(function () use ($document, $success, $error): string {
            $pieces = $this->db->fetchAllAssociative(
                'SELECT p.ID_PIECEJOINTE, s.NOM_STATUT FROM piecejointe p
                 LEFT JOIN piecejointestatut s USING (ID_PIECEJOINTESTATUT)
                 WHERE p.ID_PLATAU = ? LIMIT 2 FOR UPDATE', [$document],
            );
            if (1 !== count($pieces) || Status::VerificationStatut->value !== $pieces[0]['NOM_STATUT']) {
                return sprintf('Document %s ignoré : aucune pièce unique en attente de retour.', $document);
            }

            $id = $pieces[0]['ID_PIECEJOINTE'];
            $status = $success ? Status::Envoye : Status::Erreur;
            $message = $success ? null : (is_string($error) && '' !== trim($error) ? $error : 'Erreur inconnue');
            $diagnostic = $success ? 'Versement confirmé.' : 'Échec du versement : '.$message;
            if (null !== $message && preg_match('/\bcode\s+(\d+)\b/i', $message, $matches) && 9 === (int) $matches[1]) {
                $consultations = $this->db->fetchAllAssociative(
                    'SELECT c.ID_PLATAU, c.STATUT_AVIS, c.STATUT_PEC FROM dossierpj pj
                     JOIN dossier d USING (ID_DOSSIER) JOIN platauconsultation c ON c.ID_PLATAU = d.ID_PLATAU
                     WHERE pj.ID_PIECEJOINTE = ? LIMIT 2 FOR UPDATE', [$id],
                );
                $consultation = 1 === count($consultations) ? $consultations[0] : null;
                $retry = match (true) {
                    in_array($consultation['STATUT_AVIS'] ?? null, [Avis::TRAITE, Avis::EN_ERREUR, Avis::A_RENVOYER], true) => ['STATUT_AVIS' => Avis::A_RENVOYER],
                    in_array($consultation['STATUT_PEC'] ?? null, [Pec::PRISE_EN_COMPTE, Pec::EN_ERREUR, Pec::A_RENVOYER], true) => ['STATUT_PEC' => Pec::A_RENVOYER],
                    default => [],
                };
                if (null !== $consultation && [] !== $retry) {
                    $this->db->update('platauconsultation', $retry, ['ID_PLATAU' => $consultation['ID_PLATAU']]);
                    $status = Status::EnAttenteEnvoi;
                    $message = null;
                    $diagnostic = 'Code 9 : renvoi préparé avec '.(isset($retry['STATUT_AVIS']) ? "l'avis." : 'la PEC.');
                } else {
                    $message = 'Code 9 : impossible d’identifier la consultation ou l’objet à renvoyer.';
                    $diagnostic = $message;
                }
            }

            $this->db->executeStatement(
                'UPDATE piecejointe SET ID_PIECEJOINTESTATUT = (SELECT ID_PIECEJOINTESTATUT FROM piecejointestatut WHERE NOM_STATUT = ?),
                 MESSAGE_ERREUR = ? WHERE ID_PIECEJOINTE = ?',
                [$status->value, null === $message ? null : mb_substr($message, 0, 255), $id],
            );

            return sprintf('Document %s : %s', $document, $diagnostic);
        });
    }
}
