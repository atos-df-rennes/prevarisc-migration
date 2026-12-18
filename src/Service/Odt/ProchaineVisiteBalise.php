<?php

namespace App\Service\Odt;

use App\Utils\DateFormatterFr;

final readonly class ProchaineVisiteBalise
{
    public function resoudre(?string $dateReference, int $periodicite): string
    {
        if (null === $dateReference || $periodicite <= 0) {
            return '';
        }

        $dateBase = \DateTime::createFromFormat('Y-m-d', substr($dateReference, 0, 10));
        if (!$dateBase instanceof \DateTime) {
            return '';
        }

        $dateBase->modify('+'.$periodicite.' months');

        return DateFormatterFr::formatMoisAnnee($dateBase);
    }
}
