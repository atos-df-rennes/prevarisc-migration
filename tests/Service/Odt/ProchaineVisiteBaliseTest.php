<?php

declare(strict_types=1);

namespace App\Tests\Service\Odt;

use App\Service\Odt\ProchaineVisiteBalise;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProchaineVisiteBaliseTest extends TestCase
{
    #[DataProvider('casProchaineVisite')]
    public function testResoudre(?string $date, int $periodicite, string $attendu): void
    {
        $this->assertSame($attendu, new ProchaineVisiteBalise()->resoudre($date, $periodicite));
    }

    /**
     * @return iterable<string, array{?string, int, string}>
     */
    public static function casProchaineVisite(): iterable
    {
        yield 'février' => ['2024-01-15', 1, 'février 2024'];
        yield 'date avec heure et passage d’année' => ['2024-12-15 12:00:00', 1, 'janvier 2025'];
        yield 'août et grande périodicité' => ['2024-08-15', 36, 'août 2027'];
        yield 'décembre' => ['2024-11-15', 1, 'décembre 2024'];
        yield 'débordement fin de mois' => ['2024-01-31', 1, 'mars 2024'];
        yield 'date absente' => [null, 1, ''];
        yield 'date vide' => ['', 1, ''];
        yield 'date invalide' => ['invalide', 1, ''];
        yield 'périodicité nulle' => ['2024-01-15', 0, ''];
        yield 'périodicité négative' => ['2024-01-15', -1, ''];
    }
}
