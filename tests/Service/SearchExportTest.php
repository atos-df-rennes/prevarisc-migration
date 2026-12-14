<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\SearchExport;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class SearchExportTest extends TestCase
{
    public function testExportEtablissementsPreservesColumnValues(): void
    {
        ob_start();
        new SearchExport()->exportEtablissements([
            [
                'LIBELLE_COMMUNE' => '=Commune',
                'DATE_DERNIER_AVIS' => '2026-01-15',
                'EFFECTIFPUBLIC_ETABLISSEMENTINFORMATIONS' => '12',
                'EFFECTIFPERSONNEL_ETABLISSEMENTINFORMATIONS' => '3',
                'DATE_DERNIERE_VISITE' => '2026-02-10',
                'PERIODICITE_ETABLISSEMENTINFORMATIONS' => '36',
                'LOCALSOMMEIL_ETABLISSEMENTINFORMATIONS' => true,
                'ID_AVIS' => 2,
                'FACTDANGE_DOSSIER' => 'Critique',
            ],
            [
                'ID_AVIS' => 1,
                'FACTDANGE_DOSSIER' => 'Ne doit pas être exporté',
            ],
        ]);
        $ods = (string) ob_get_clean();

        $sheet = $this->loadExport($ods);

        $this->assertSame('Commune', $sheet->getCell('A1')->getValue());
        $this->assertSame('Groupement(s)', $sheet->getCell('Y1')->getValue());
        $this->assertTrue($sheet->getStyle('Y1')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('Z1')->getFont()->getBold());
        $this->assertSame('=Commune', $sheet->getCell('A2')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
        $this->assertSame('15/01/2026', $sheet->getCell('J2')->getValue());
        $this->assertSame(15, $sheet->getCell('M2')->getValue());
        $this->assertSame(12, $sheet->getCell('N2')->getValue());
        $this->assertSame(3, $sheet->getCell('O2')->getValue());
        $this->assertSame('10/02/2026', $sheet->getCell('P2')->getValue());
        $this->assertSame('10/02/2029', $sheet->getCell('Q2')->getValue());
        $this->assertSame('oui', $sheet->getCell('W2')->getValue());
        $this->assertSame('Critique', $sheet->getCell('X2')->getValue());
        $this->assertSame('', $sheet->getCell('X3')->getValue());
        $this->assertEmpty($sheet->getCell('J3')->getValue());
        $this->assertEmpty($sheet->getCell('P3')->getValue());
        $this->assertEmpty($sheet->getCell('Q3')->getValue());
    }

    public function testExportDossiersAddsReferenceColumnBeforeObjectAndShiftsRemainingColumns(): void
    {
        ob_start();
        new SearchExport()->exportDossiers([
            [
                'REFCOURRIER_DOSSIER' => 'REF-2026-01',
                'OBJET_DOSSIER' => 'Objet du dossier',
                'ID_PLATAU' => 'PLATAU-123',
                'ID_PIECEJOINTE' => 1,
            ],
            ['ID_PLATAU' => null],
            [],
        ]);
        $ods = (string) ob_get_clean();

        $sheet = $this->loadExport($ods);

        $this->assertSame('Référence courrier', $sheet->getCell('M1')->getValue());
        $this->assertSame('Objet du dossier', $sheet->getCell('N1')->getValue());
        $this->assertSame('REF-2026-01', $sheet->getCell('M2')->getValue());
        $this->assertSame('Objet du dossier', $sheet->getCell('N2')->getValue());
        $this->assertSame('Identifiant PLATAU', $sheet->getCell('W1')->getValue());
        $this->assertTrue($sheet->getStyle('W1')->getFont()->getBold());
        $this->assertFalse($sheet->getStyle('X1')->getFont()->getBold());
        $this->assertSame('PLATAU-123', $sheet->getCell('W2')->getValue());
        $this->assertEmpty($sheet->getCell('W3')->getValue());
        $this->assertEmpty($sheet->getCell('W4')->getValue());
    }

    private function loadExport(string $ods): Worksheet
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'prevarisc-export-');
        if (false === $temporaryFile) {
            self::fail('Unable to create a temporary ODS file.');
        }

        try {
            file_put_contents($temporaryFile, $ods);

            return IOFactory::createReader('Ods')->load($temporaryFile)->getActiveSheet();
        } finally {
            unlink($temporaryFile);
        }
    }
}
