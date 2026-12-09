<?php

declare(strict_types=1);

namespace App\Tests\Service\Odt;

use App\Service\Odt\LocalSommeilBalise;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LocalSommeilBaliseTest extends TestCase
{
    /**
     * @param array<string, mixed> $informations
     */
    #[DataProvider('casBalise')]
    public function testResoudre(string $typesAvecSommeil, array $informations, string $attendu): void
    {
        $this->assertSame($attendu, new LocalSommeilBalise($typesAvecSommeil)->resoudre($informations));
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, string}>
     */
    public static function casBalise(): iterable
    {
        $erpR = ['ID_GENRE' => '2', 'ID_TYPE' => '17', 'LOCALSOMMEIL_ETABLISSEMENTINFORMATIONS' => '1'];

        yield 'R avec locaux' => ['7;11', $erpR, 'h'];
        yield 'U avec locaux' => ['7;11', array_replace($erpR, ['ID_TYPE' => 22]), 'h'];
        yield 'sans locaux' => ['7;11', array_replace($erpR, ['LOCALSOMMEIL_ETABLISSEMENTINFORMATIONS' => '0']), ''];
        yield 'J exclu' => ['7;11', array_replace($erpR, ['ID_TYPE' => '7']), ''];
        yield 'O exclu' => ['7;11', array_replace($erpR, ['ID_TYPE' => '11']), ''];
        yield 'autre genre' => ['7;11', array_replace($erpR, ['ID_GENRE' => '3']), ''];
        yield 'liste personnalisée' => ['17;22', $erpR, ''];
        yield 'liste personnalisée sans J' => ['17;22', array_replace($erpR, ['ID_TYPE' => '7']), 'h'];
        yield 'type absent' => ['7;11', array_replace($erpR, ['ID_TYPE' => null]), ''];
        yield 'locaux non renseignés' => ['7;11', array_replace($erpR, ['LOCALSOMMEIL_ETABLISSEMENTINFORMATIONS' => null]), ''];
        yield 'fiche absente' => ['7;11', [], ''];
    }
}
