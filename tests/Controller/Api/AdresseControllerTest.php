<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Controller\Api\AdresseController;
use App\Repository\EtablissementAdresseRepository;
use App\Service\CommuneAutocompleteService;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Result;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class AdresseControllerTest extends TestCase
{
    public function testGetCommunesDelegatesSearchAndReturnsResponseEnvelope(): void
    {
        $rows = [['CODEPOSTAL_COMMUNE' => '35000', 'LIBELLE_COMMUNE' => 'Rennes']];
        $communeAutocompleteService = $this->createMock(CommuneAutocompleteService::class);
        $communeAutocompleteService->expects($this->once())
            ->method('search')
            ->with('35000', 12)
            ->willReturn($rows);

        $controller = new AdresseController(
            $this->createStub(Connection::class),
            $this->createStub(EtablissementAdresseRepository::class),
            $communeAutocompleteService,
        );

        $response = $controller->getCommunes('35000', 12);
        $content = $response->getContent();

        $this->assertIsString($content);
        $this->assertSame(['response' => $rows], json_decode($content, true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     */
    #[DataProvider('addressParameters')]
    public function testAddressParametersUseQueryBeforePost(array $query, array $body, string $codeInsee, string $term, int $idRue): void
    {
        $result = $this->createStub(Result::class);
        $result->method('fetchAllAssociative')->willReturn([]);
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->once())
            ->method('executeQuery')
            ->with(
                'SELECT * FROM adresserue WHERE NUMINSEE_COMMUNE = ? AND LIBELLE_RUE LIKE ?',
                [$codeInsee, '%'.$term.'%'],
            )
            ->willReturn($result);

        $repository = $this->createMock(EtablissementAdresseRepository::class);
        $repository->expects($this->once())->method('findDistinctNumerosByRue')->with($idRue)->willReturn([]);
        $controller = new AdresseController($connection, $repository, $this->createStub(CommuneAutocompleteService::class));
        $request = new Request($query, $body);

        $this->assertSame('{"response":[]}', $controller->getVoies($request)->getContent());
        $this->assertSame('{"response":[]}', $controller->getNumeros($request)->getContent());
    }

    public function testEmptyQueryParametersTakePrecedenceOverPost(): void
    {
        $controller = new AdresseController(
            $this->createStub(Connection::class),
            $this->createStub(EtablissementAdresseRepository::class),
            $this->createStub(CommuneAutocompleteService::class),
        );
        $request = new Request(
            ['code_insee' => '', 'q' => '', 'id_rue' => ''],
            ['code_insee' => ['ignored'], 'q' => ['ignored'], 'id_rue' => ['ignored']],
        );

        $this->assertSame('{"response":[]}', $controller->getVoies($request)->getContent());
        $this->assertSame('{"response":[]}', $controller->getNumeros($request)->getContent());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, mixed>, string, string, int}>
     */
    public static function addressParameters(): iterable
    {
        yield 'GET' => [['code_insee' => '35000', 'q' => 'rue', 'id_rue' => '12'], [], '35000', 'rue', 12];
        yield 'POST' => [[], ['code_insee' => '29000', 'q' => 'place', 'id_rue' => '34'], '29000', 'place', 34];
        yield 'GET prioritaire' => [
            ['code_insee' => '35000', 'q' => 'rue', 'id_rue' => '12'],
            ['code_insee' => ['ignored'], 'q' => ['ignored'], 'id_rue' => ['ignored']],
            '35000', 'rue', 12,
        ];
    }
}
