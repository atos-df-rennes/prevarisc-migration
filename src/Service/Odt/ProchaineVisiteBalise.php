<?php

namespace App\Service\Odt;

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
        $moisFr = [
            1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
            5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
            9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
        ];

        return $moisFr[(int) $dateBase->format('n')].' '.$dateBase->format('Y');
    }
}
