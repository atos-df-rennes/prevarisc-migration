<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Controller\Api\AdresseController;
use App\Repository\CommuneRepository;
use App\Repository\EtablissementAdresseRepository;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AdresseControllerTest extends TestCase
{
    #[DataProvider('postalCodeLimits')]
    public function testGetCommunesByPostalCodeDelegatesWithNormalizedLimit(?int $limit, int $expectedLimit): void
    {
        $rows = [['CODEPOSTAL_COMMUNE' => '35000', 'LIBELLE_COMMUNE' => 'Rennes']];
        $communeRepository = $this->createMock(CommuneRepository::class);
        $communeRepository->expects($this->once())
            ->method('findByCodePostal')
            ->with('35000', $expectedLimit)
            ->willReturn($rows);

        $controller = new AdresseController(
            $this->createStub(Connection::class),
            $this->createStub(EtablissementAdresseRepository::class),
            $communeRepository,
        );

        $response = $controller->getCommunes('35000', $limit);
        $content = $response->getContent();

        $this->assertIsString($content);
        $this->assertSame(['response' => $rows], json_decode($content, true, flags: JSON_THROW_ON_ERROR));
    }

    public function testGetCommunesWithoutQueryReturnsEmptyResponseWithoutRepositoryCall(): void
    {
        $communeRepository = $this->createMock(CommuneRepository::class);
        $communeRepository->expects($this->never())->method('findByCodePostal');

        $controller = new AdresseController(
            $this->createStub(Connection::class),
            $this->createStub(EtablissementAdresseRepository::class),
            $communeRepository,
        );

        $content = $controller->getCommunes()->getContent();

        $this->assertIsString($content);
        $this->assertSame(['response' => []], json_decode($content, true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * @return iterable<string, array{?int, int}>
     */
    public static function postalCodeLimits(): iterable
    {
        yield 'default' => [null, 50];
        yield 'minimum' => [0, 1];
        yield 'maximum' => [51, 50];
        yield 'within bounds' => [12, 12];
    }
}
