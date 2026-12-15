<?php

declare(strict_types=1);

namespace App\Tests\Service\Commission;

use App\Dto\Repository\DossierAffectationDto;
use App\Entity\Commune;
use App\Entity\EtablissementAdresse;
use App\Repository\EtablissementAdresseRepository;
use App\Service\Commission\OdjDossierEnricher;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use PHPUnit\Framework\TestCase;

final class OdjDossierEnricherTest extends TestCase
{
    public function testListeVideSansRequete(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->never())->method('fetchAllKeyValue');
        $connection->expects($this->never())->method('fetchAllAssociativeIndexed');
        $connection->expects($this->never())->method('fetchAllAssociative');
        $adresses = $this->createMock(EtablissementAdresseRepository::class);
        $adresses->expects($this->never())->method('get');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('createQuery');

        $this->assertSame([], (new OdjDossierEnricher($connection, $adresses, $entityManager))->enrich([]));
    }

    public function testEnrichitLesDossiersSansPartagerLeursDocuments(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('fetchAllKeyValue')->willReturn([1 => '10', 2 => '10', 3 => '20']);
        $connection->expects($this->once())->method('fetchAllAssociativeIndexed')->willReturn([
            10 => ['LIBELLE_ETABLISSEMENTINFORMATIONS' => 'Établissement'],
        ]);
        $connection->expects($this->exactly(3))->method('fetchAllAssociative')->willReturnOnConsecutiveCalls(
            [['ID_FILS_ETABLISSEMENT' => 10, 'LIBELLE_ETABLISSEMENTINFORMATIONS' => 'Parent']],
            [
                ['ID_DOSSIER' => 1, 'NUM_DOCURBA' => 'A'],
                ['ID_DOSSIER' => 1, 'NUM_DOCURBA' => 'B'],
                ['ID_DOSSIER' => 2, 'NUM_DOCURBA' => 'C'],
            ],
            [['ID_DOSSIER' => 2, 'NOM_UTILISATEURINFORMATIONS' => 'Nom', 'PRENOM_UTILISATEURINFORMATIONS' => 'Prénom']],
        );

        $commune = (new Commune())->setLibelle('Commune');
        $adresse = (new EtablissementAdresse())->setCommune($commune);
        $precharge = false;
        $query = $this->createMock(Query::class);
        $query->expects($this->once())->method('setParameter')->with('ids', [10, 20])->willReturnSelf();
        $query->expects($this->once())->method('getResult')->willReturnCallback(static function () use (&$precharge): array {
            $precharge = true;

            return [];
        });
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('createQuery')->willReturn($query);
        $adresses = $this->createMock(EtablissementAdresseRepository::class);
        $adresses->expects($this->exactly(2))->method('get')->willReturnCallback(
            function (int $id) use (&$precharge, $adresse): array {
                $this->assertTrue($precharge);

                return 10 === $id ? [$adresse] : [];
            }
        );
        $dossiers = array_map(static fn (int $id): DossierAffectationDto => DossierAffectationDto::fromArray(['ID_DOSSIER' => $id]), [1, 2, 3, 4]);

        $resultat = (new OdjDossierEnricher($connection, $adresses, $entityManager))->enrich($dossiers);

        $this->assertSame($dossiers, $resultat);
        $this->assertSame([
            'informations' => ['LIBELLE_ETABLISSEMENTINFORMATIONS' => 'Établissement'],
            'adresses' => [['LIBELLE_COMMUNE' => 'Commune']],
            'parents' => [['LIBELLE_ETABLISSEMENTINFORMATIONS' => 'Parent']],
        ], $resultat[0]->infosEtab);
        $this->assertSame($resultat[0]->infosEtab, $resultat[1]->infosEtab);
        $this->assertSame([['NUM_DOCURBA' => 'A'], ['NUM_DOCURBA' => 'B']], $resultat[0]->listeDocUrba);
        $this->assertSame([['NUM_DOCURBA' => 'C']], $resultat[1]->listeDocUrba);
        $this->assertSame([], $resultat[0]->preventionnistes);
        $this->assertSame([['NOM_UTILISATEURINFORMATIONS' => 'Nom', 'PRENOM_UTILISATEURINFORMATIONS' => 'Prénom']], $resultat[1]->preventionnistes);
        $this->assertSame(['LIBELLE_ETABLISSEMENTINFORMATIONS' => ''], $resultat[2]->infosEtab['informations']);
        $this->assertSame([], $resultat[2]->listeDocUrba);
        $this->assertNull($resultat[3]->infosEtab);
        $this->assertNull($resultat[3]->listeDocUrba);
        $this->assertNull($resultat[3]->preventionnistes);
    }

    public function testAucunEtablissementNeDeclenchePasLesAutresChargements(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())->method('fetchAllKeyValue')->willReturn([]);
        $connection->expects($this->never())->method('fetchAllAssociativeIndexed');
        $connection->expects($this->never())->method('fetchAllAssociative');
        $adresses = $this->createMock(EtablissementAdresseRepository::class);
        $adresses->expects($this->never())->method('get');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('createQuery');
        $dossier = DossierAffectationDto::fromArray(['ID_DOSSIER' => 1]);

        $this->assertSame([$dossier], (new OdjDossierEnricher($connection, $adresses, $entityManager))->enrich([$dossier]));
        $this->assertNull($dossier->infosEtab);
    }
}
