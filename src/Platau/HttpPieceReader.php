<?php

declare(strict_types=1);

namespace App\Platau;

final readonly class HttpPieceReader extends PlatauApiReader
{
    /** @return list<mixed> */
    public function pieces(string $dossier): array
    {
        $pieces = $this->read('GET', 'dossiers/'.rawurlencode($dossier).'/pieces', []);
        if (!array_is_list($pieces)) {
            throw new ReceptionException('Liste des pièces incorrecte.');
        }

        return $pieces;
    }

    /** @return iterable<string> */
    public function consultationIds(string $id): iterable
    {
        foreach ($this->consultationRows(
            ['criteresSurDossiers' => ['idDossier' => $id]],
            10,
            new ReceptionException('Recherche des consultations incorrecte.'),
        ) as $result) {
            $dossier = is_array($result) ? ($result['dossier'] ?? null) : null;
            if (!is_array($dossier) || ($dossier['idDossier'] ?? null) !== $id) {
                throw new ReceptionException('Dossier de consultation incorrect.');
            }
            $consultations = $dossier['consultations'] ?? null;
            if (!is_array($consultations) || !array_is_list($consultations)) {
                throw new ReceptionException('Liste de consultations incorrecte.');
            }

            foreach ($consultations as $consultation) {
                $consultationId = is_array($consultation) ? ($consultation['idConsultation'] ?? null) : null;
                if (!is_string($consultationId) || '' === trim($consultationId)) {
                    throw new ReceptionException('Identifiant de consultation incorrect.');
                }

                yield $consultationId;
            }
        }
    }
}
