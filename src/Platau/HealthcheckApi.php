<?php

declare(strict_types=1);

namespace App\Platau;

final readonly class HealthcheckApi extends PlatauApiReader
{
    public function verifier(): void
    {
        $etat = $this->read('GET', 'healthcheck', []);
        foreach (['etatGeneral', 'etatBdd'] as $indicateur) {
            if (true !== ($etat[$indicateur] ?? null)) {
                throw new PlatauException($indicateur." de Plat'AU non fonctionnel actuellement.");
            }
        }
    }
}
