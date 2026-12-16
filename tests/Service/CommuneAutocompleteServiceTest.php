<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Repository\CommuneRepository;
use App\Service\CommuneAutocompleteService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class CommuneAutocompleteServiceTest extends TestCase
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

        $service = new CommuneAutocompleteService($communeRepository);

        $this->assertSame($rows, $service->search('35000', $limit));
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

        $service = new CommuneAutocompleteService($communeRepository);

        $this->assertSame($rows, $service->search('Ren'));
    }

    public function testEmptyQueryReturnsNoResultsWithoutCallingRepository(): void
    {
        $communeRepository = $this->createMock(CommuneRepository::class);
        $communeRepository->expects($this->never())->method('findByCodePostal');
        $communeRepository->expects($this->never())->method('findByLibelle');

        $service = new CommuneAutocompleteService($communeRepository);

        $this->assertSame([], $service->search(''));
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
