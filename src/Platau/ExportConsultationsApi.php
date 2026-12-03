<?php

declare(strict_types=1);

namespace App\Platau;

use App\Enum\Platau\EtatConsultation;

abstract readonly class ExportConsultationsApi extends PlatauApiReader
{
    protected function checkedDate(string $date, string $label): string
    {
        if (1 !== preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new PlatauException(sprintf('Date %s incorrecte.', $label));
        }

        return $date;
    }

    /**
     * @param list<int> $states
     *
     * @return iterable<array{id: string, state: int}>
     */
    public function candidates(?string $consultationId, array $states = [EtatConsultation::VERSEE->value, EtatConsultation::REFUSEE->value]): iterable
    {
        // Les écritures retirent des consultations des pages suivantes : finir la recherche avant le premier yield.
        $candidates = [];
        foreach ($this->search($consultationId, $states) as [, $consultation]) {
            $id = $consultation['idConsultation'];
            $state = $consultation['nomEtatConsultation'] ?? null;
            if (!is_array($state) || !is_int($state['idNom'] ?? null)) {
                throw new PlatauException("État de consultation Plat'AU incorrect.");
            }

            if (null !== $consultationId || in_array($state['idNom'], $states, true)) {
                $candidates[$id] = ['id' => $id, 'state' => $state['idNom']];
            }
        }

        yield from array_values($candidates);
    }

    /**
     * @param list<int> $states
     *
     * @return \Generator<int, array{array<array-key, mixed>, array{idConsultation: string, ...}}>
     */
    protected function search(?string $id, array $states = [EtatConsultation::VERSEE->value, EtatConsultation::REFUSEE->value]): \Generator
    {
        $criteria = null === $id ? ['nomEtatConsultation' => $states] : ['idConsultation' => $id];
        foreach ($this->consultationRows(
            ['criteresSurConsultations' => $criteria],
            100,
            new PlatauException("Pagination des consultations Plat'AU incorrecte."),
        ) as $row) {
            $dossier = is_array($row) ? ($row['dossier'] ?? null) : null;
            if (!is_array($dossier) || !is_array($dossier['consultations'] ?? null) || !array_is_list($dossier['consultations'])) {
                throw new PlatauException("Liste des consultations Plat'AU incorrecte.");
            }
            foreach ($dossier['consultations'] as $consultation) {
                if (!is_array($consultation) || !is_string($consultation['idConsultation'] ?? null) || '' === trim($consultation['idConsultation'])) {
                    throw new PlatauException("Identifiant de consultation Plat'AU incorrect.");
                }
                if (null === $id || $id === $consultation['idConsultation']) {
                    yield [$dossier, $consultation];
                    if (null !== $id) {
                        return;
                    }
                }
            }
        }
        if (null !== $id) {
            throw new PlatauException(sprintf('la consultation %s est introuvable selon les critères de recherche', $id));
        }
    }
}
