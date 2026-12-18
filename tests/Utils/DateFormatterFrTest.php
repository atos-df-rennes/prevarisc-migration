<?php

declare(strict_types=1);

namespace App\Tests\Utils;

use App\Utils\DateFormatterFr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DateFormatterFrTest extends TestCase
{
    #[DataProvider('provideFormatLong')]
    public function testFormatLong(\DateTimeInterface $date, string $attendu): void
    {
        $this->assertSame($attendu, DateFormatterFr::formatLong($date));
    }

    public static function provideFormatLong(): iterable
    {
        yield 'jour sur un chiffre ajoute un zero' => [new \DateTime('2024-01-05'), '05 janvier 2024'];
        yield 'jour sur deux chiffres' => [new \DateTime('2024-06-15'), '15 juin 2024'];
    }

    #[DataProvider('provideFormatMoisAnnee')]
    public function testFormatMoisAnnee(\DateTimeInterface $date, string $attendu): void
    {
        $this->assertSame($attendu, DateFormatterFr::formatMoisAnnee($date));
    }

    public static function provideFormatMoisAnnee(): iterable
    {
        yield 'début année' => [new \DateTime('2024-01-05'), 'janvier 2024'];
        yield 'mois accentué' => [new \DateTimeImmutable('2025-08-15'), 'août 2025'];
        yield 'fin année' => [new \DateTime('2024-12-31'), 'décembre 2024'];
    }

    #[DataProvider('provideFormatShort')]
    public function testFormatShort(?string $dateStr, string $attendu): void
    {
        $this->assertSame($attendu, DateFormatterFr::formatShort($dateStr));
    }

    public static function provideFormatShort(): iterable
    {
        yield "jour sur un chiffre n'ajoute pas de zero" => ['2024-01-05', '5 janv. 2024'];
        yield 'jour sur deux chiffres' => ['2024-06-15', '15 juin 2024'];
        yield 'date avec heure' => ['2024-01-05 10:30:00', '5 janv. 2024'];
        yield 'retourne vide si null' => [null, ''];
        yield 'retourne vide si vide' => ['', ''];
    }

    #[DataProvider('provideFormatLongFromStr')]
    public function testFormatLongFromStr(?string $dateStr, string $attendu): void
    {
        $this->assertSame($attendu, DateFormatterFr::formatLongFromStr($dateStr));
    }

    public static function provideFormatLongFromStr(): iterable
    {
        yield 'jour sur un chiffre ajoute un zero' => ['2024-01-05', '05 janvier 2024'];
        yield 'retourne vide si null' => [null, ''];
    }
}
