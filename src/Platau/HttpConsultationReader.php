<?php

declare(strict_types=1);

namespace App\Platau;

final readonly class HttpConsultationReader extends PlatauApiReader implements ConsultationReader
{
    public function details(string $id): array
    {
        foreach ($this->rows(['idConsultation' => $id], 10) as $row) {
            if (!is_array($row) || !is_array($row['dossier'] ?? null)
                || !is_array($row['dossier']['consultations'] ?? null) || 1 !== count($row['dossier']['consultations'])) {
                throw new PlatauException("Réponse Plat'AU incorrecte : une consultation par dossier est attendue.");
            }

            return $row;
        }

        throw new PlatauException(sprintf('la consultation %s est introuvable selon les critères de recherche', $id));
    }

    /** @return list<mixed> Toutes les pages sont lues avant la première écriture dans Prevarisc. */
    public function byState(int $state): array
    {
        return iterator_to_array($this->rows(['nomEtatConsultation' => [$state]], 100), false);
    }

    /**
     * @param array<string, mixed> $criteria
     *
     * @return \Generator<int, mixed>
     */
    private function rows(array $criteria, int $pageSize): \Generator
    {
        $page = 0;
        do {
            $data = $this->read('POST', 'consultations/recherche', [
                'query' => ['colonneTri' => 'DT_LIMITE_DE_REPONSE', 'sensTri' => 'DESC', 'numeroPage' => $page, 'nbElementsParPage' => $pageSize],
                'json' => ['criteresSurConsultations' => $criteria],
            ]);
            $pages = $data['nombrePages'] ?? null;
            $results = $data['resultats'] ?? null;
            if (!is_int($pages) || $pages < 0 || !is_array($results) || !array_is_list($results)) {
                throw new PlatauException("La pagination renvoyée par Plat'AU est incorrecte.");
            }

            yield from $results;
        } while (++$page < $pages);
    }
}
