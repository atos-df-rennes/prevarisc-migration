<?php

declare(strict_types=1);

namespace App\Tests\Service\Etablissement;

use App\Repository\EtablissementRepository;
use App\Service\DossierSearchService;
use App\Service\Etablissement\CategorieEffectiveSql;
use App\Service\EtablissementSearchService;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[Group('functional')]
final class CategorieEffectiveSqlTest extends KernelTestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection = self::getContainer()->get(Connection::class);
    }

    private function creerTablesTemporaires(): void
    {
        $this->connection->executeStatement('CREATE TEMPORARY TABLE etablissement (ID_ETABLISSEMENT INT PRIMARY KEY, DATESUPPRESSION_ETABLISSEMENT DATETIME NULL)');
        $this->connection->executeStatement('CREATE TEMPORARY TABLE etablissementlie (ID_ETABLISSEMENT INT, ID_FILS_ETABLISSEMENT INT)');
        $this->connection->executeStatement('CREATE TEMPORARY TABLE etablissementinformations (ID_ETABLISSEMENTINFORMATIONS INT PRIMARY KEY, ID_ETABLISSEMENT INT, ID_GENRE INT, ID_CATEGORIE INT NULL)');
        $this->connection->executeStatement("INSERT INTO etablissement VALUES (10, NULL), (11, NULL), (12, NULL), (13, NULL), (14, NULL), (15, NULL), (16, '2026-01-01'), (17, NULL), (18, NULL), (19, NULL), (20, NULL)");
        $this->connection->executeStatement('INSERT INTO etablissementlie VALUES (10, 11), (10, 12), (14, 13), (16, 15), (10, 17), (19, 18)');
        $this->connection->executeStatement('INSERT INTO etablissementinformations VALUES
            (1, 10, 2, 1), (2, 10, 2, 5), (3, 11, 3, 1), (4, 12, 3, NULL),
            (5, 13, 3, 1), (6, 15, 3, 1), (7, 17, 2, 1), (8, 18, 3, 1),
            (9, 19, 2, NULL), (10, 20, 3, 1)');
    }

    protected function tearDown(): void
    {
        $this->connection->close();
        parent::tearDown();
    }

    public function testCategorieEffectiveEtFiltre(): void
    {
        $this->creerTablesTemporaires();
        $expression = CategorieEffectiveSql::expression('info');
        $rows = $this->connection->fetchAllKeyValue("SELECT info.ID_ETABLISSEMENT, $expression
            FROM etablissementinformations info
            WHERE info.ID_ETABLISSEMENTINFORMATIONS != 1
            ORDER BY info.ID_ETABLISSEMENT");

        $this->assertEquals([10 => 5, 11 => 5, 12 => 5, 13 => null, 15 => 1, 17 => 1, 18 => null, 19 => null, 20 => 1], $rows);

        $ids = $this->connection->fetchFirstColumn("SELECT info.ID_ETABLISSEMENT
            FROM etablissementinformations info
            WHERE ($expression) = 5
            ORDER BY info.ID_ETABLISSEMENT");
        $this->assertEquals([10, 11, 12], $ids);
    }

    public function testRecherchesEtExportsExecutentLesRequetes(): void
    {
        $etablissements = self::getContainer()->get(EtablissementSearchService::class);
        $criteres = [
            'label' => null, 'identifiant' => 'categorie-test-inexistant',
            'genres' => null, 'categories' => [5], 'classes' => null, 'familles' => null,
            'typesActivites' => null, 'avisFavorable' => null, 'statuts' => null,
            'localSommeil' => null, 'lon' => null, 'lat' => null, 'parent' => null,
            'city' => null, 'street' => null, 'number' => null, 'commissions' => null,
            'groupementsTerritoriaux' => null, 'preventionniste' => null,
        ];
        $this->assertSame([], $etablissements->etablissements(...$criteres)['results']);
        $this->assertSame([], $etablissements->extractionEtablissements(...$criteres)['results']);

        $dossiers = self::getContainer()->get(DossierSearchService::class);
        $this->assertSame([], $dossiers->dossiers(null, 'categorie-test-inexistant', null, null, null)['results']);
        $this->assertSame([], $dossiers->extractionDossiers(null, 'categorie-test-inexistant', null, null, null)['results']);

        $repository = self::getContainer()->get(EtablissementRepository::class);
        $this->assertSame([], $repository->findERPOuvertsSousAvisDefavorable(numInseeCommune: 'categorie-test-inexistant'));
    }
}
