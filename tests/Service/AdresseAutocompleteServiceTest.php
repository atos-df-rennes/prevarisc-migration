<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Repository\AdresseRueRepository;
use App\Repository\CommuneRepository;
use App\Repository\EtablissementAdresseRepository;
use App\Service\AdresseAutocompleteService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class AdresseAutocompleteServiceTest extends TestCase
{
    #[DataProvider('limits')]
    public function testPostalCodeSearchNormalizesLimit(?int $limit, int $expectedLimit): void
    {
        $rows = [['CODEPOSTAL_COMMUNE' => '35000', 'LIBELLE_COMMUNE' => 'Rennes']];
        $communeRepository = $this->createMock(CommuneRepository::class);
        $communeRepository->expects($this->once())
            ->method('findByCodePostal')
            ->with('35000', $expectedLimit)
            ->willReturn($rows);
        $communeRepository->expects($this->never())->method('findByLibelle');

        $service = new AdresseAutocompleteService($communeRepository, $this->createStub(AdresseRueRepository::class), $this->createStub(EtablissementAdresseRepository::class));

        $this->assertSame($rows, $service->searchCommunes('35000', $limit));
    }

    public function testNameSearchUsesLibelleRepositoryMethod(): void
    {
        $rows = [['NUMINSEE_COMMUNE' => '35238', 'LIBELLE_COMMUNE' => 'Rennes']];
        $communeRepository = $this->createMock(CommuneRepository::class);
        $communeRepository->expects($this->once())
            ->method('findByLibelle')
            ->with('Ren', 50)
            ->willReturn($rows);
        $communeRepository->expects($this->never())->method('findByCodePostal');

        $service = new AdresseAutocompleteService($communeRepository, $this->createStub(AdresseRueRepository::class), $this->createStub(EtablissementAdresseRepository::class));

        $this->assertSame($rows, $service->searchCommunes('Ren'));
    }

    public function testEmptyQueryReturnsNoResultsWithoutCallingRepository(): void
    {
        $communeRepository = $this->createMock(CommuneRepository::class);
        $communeRepository->expects($this->never())->method('findByCodePostal');
        $communeRepository->expects($this->never())->method('findByLibelle');

        $service = new AdresseAutocompleteService($communeRepository, $this->createStub(AdresseRueRepository::class), $this->createStub(EtablissementAdresseRepository::class));

        $this->assertSame([], $service->searchCommunes(''));
    }

    #[DataProvider('voieQueries')]
    public function testVoiesSearchDelegatesWithQuery(string $query): void
    {
        $rows = [['ID_RUE' => '12', 'LIBELLE_RUE' => 'Rue de Rennes']];
        $repository = $this->createMock(AdresseRueRepository::class);
        $repository->expects($this->once())->method('findForAutocomplete')->with('35238', $query)->willReturn($rows);
        $service = new AdresseAutocompleteService($this->createStub(CommuneRepository::class), $repository, $this->createStub(EtablissementAdresseRepository::class));

        $this->assertSame($rows, $service->searchVoies('35238', $query));
    }

    #[DataProvider('rueIdentifiers')]
    public function testNumerosSearchCastsRueId(string $idRue, int $expectedId): void
    {
        $rows = [['NUMERO_ADRESSE' => '2']];
        $repository = $this->createMock(EtablissementAdresseRepository::class);
        $repository->expects($this->once())->method('findDistinctNumerosByRue')->with($expectedId)->willReturn($rows);
        $service = new AdresseAutocompleteService($this->createStub(CommuneRepository::class), $this->createStub(AdresseRueRepository::class), $repository);

        $this->assertSame($rows, $service->searchNumeros($idRue));
    }

    public function testLibellesReturnRowsOrNull(): void
    {
        $commune = ['NUMINSEE_COMMUNE' => '35238'];
        $rue = ['ID_RUE' => '12'];
        $communes = $this->createMock(CommuneRepository::class);
        $communes->expects($this->exactly(2))->method('findRowByCodeInsee')
            ->willReturnMap([['35238', $commune], ['00000', null]]);
        $rues = $this->createMock(AdresseRueRepository::class);
        $rues->expects($this->exactly(2))->method('findRowById')
            ->willReturnMap([[12, $rue], [0, null]]);
        $service = new AdresseAutocompleteService($communes, $rues, $this->createStub(EtablissementAdresseRepository::class));

        $this->assertSame($commune, $service->getLibelleCommune('35238'));
        $this->assertNull($service->getLibelleCommune('00000'));
        $this->assertSame($rue, $service->getLibelleRue('12'));
        $this->assertNull($service->getLibelleRue('invalide'));
    }

    public function testEmptyIdentifiersDoNotQueryRepositories(): void
    {
        $communes = $this->createMock(CommuneRepository::class);
        $communes->expects($this->never())->method('findRowByCodeInsee');
        $rues = $this->createMock(AdresseRueRepository::class);
        $rues->expects($this->never())->method('findForAutocomplete');
        $rues->expects($this->never())->method('findRowById');
        $adresses = $this->createMock(EtablissementAdresseRepository::class);
        $adresses->expects($this->never())->method('findDistinctNumerosByRue');
        $service = new AdresseAutocompleteService($communes, $rues, $adresses);

        $this->assertSame([], $service->searchVoies('', 'rue'));
        $this->assertSame([], $service->searchNumeros(''));
        $this->assertNull($service->getLibelleCommune(''));
        $this->assertNull($service->getLibelleRue(''));
    }

    /** @return iterable<string, array{string}> */
    public static function voieQueries(): iterable
    {
        yield 'sans filtre' => [''];
        yield 'avec filtre' => ['rue'];
        yield 'zéro' => ['0'];
    }

    /** @return iterable<string, array{string, int}> */
    public static function rueIdentifiers(): iterable
    {
        yield 'identifiant' => ['12', 12];
        yield 'zéro' => ['0', 0];
        yield 'invalide' => ['invalide', 0];
    }

    /**
     * @return iterable<string, array{?int, int}>
     */
    public static function limits(): iterable
    {
        yield 'default for null' => [null, 50];
        yield 'minimum' => [0, 1];
        yield 'maximum' => [51, 50];
        yield 'within bounds' => [12, 12];
    }
}
