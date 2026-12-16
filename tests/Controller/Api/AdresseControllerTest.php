<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Controller\Api\AdresseController;
use App\Service\AdresseAutocompleteService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class AdresseControllerTest extends TestCase
{
    public function testGetCommunesDelegatesSearchAndReturnsResponseEnvelope(): void
    {
        $rows = [['CODEPOSTAL_COMMUNE' => '35000', 'LIBELLE_COMMUNE' => 'Rennes']];
        $adresseAutocompleteService = $this->createMock(AdresseAutocompleteService::class);
        $adresseAutocompleteService->expects($this->once())
            ->method('searchCommunes')
            ->with('35000', 12)
            ->willReturn($rows);

        $controller = new AdresseController($adresseAutocompleteService);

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
    public function testAddressParametersUseQueryBeforePost(array $query, array $body, string $codeInsee, string $term, string $idRue): void
    {
        $service = $this->createMock(AdresseAutocompleteService::class);
        $service->expects($this->once())->method('searchVoies')->with($codeInsee, $term)->willReturn([]);
        $service->expects($this->once())->method('searchNumeros')->with($idRue)->willReturn([]);
        $controller = new AdresseController($service);
        $request = new Request($query, $body);

        $this->assertSame('{"response":[]}', $controller->getVoies($request)->getContent());
        $this->assertSame('{"response":[]}', $controller->getNumeros($request)->getContent());
    }

    public function testEmptyQueryParametersTakePrecedenceOverPost(): void
    {
        $service = $this->createMock(AdresseAutocompleteService::class);
        $service->expects($this->once())->method('searchVoies')->with('', '')->willReturn([]);
        $service->expects($this->once())->method('searchNumeros')->with('')->willReturn([]);
        $controller = new AdresseController($service);
        $request = new Request(
            ['code_insee' => '', 'q' => '', 'id_rue' => ''],
            ['code_insee' => ['ignored'], 'q' => ['ignored'], 'id_rue' => ['ignored']],
        );

        $this->assertSame('{"response":[]}', $controller->getVoies($request)->getContent());
        $this->assertSame('{"response":[]}', $controller->getNumeros($request)->getContent());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, mixed>, string, string, string}>
     */
    public static function addressParameters(): iterable
    {
        yield 'GET' => [['code_insee' => '35000', 'q' => 'rue', 'id_rue' => '12'], [], '35000', 'rue', '12'];
        yield 'POST' => [[], ['code_insee' => '29000', 'q' => 'place', 'id_rue' => '34'], '29000', 'place', '34'];
        yield 'GET prioritaire' => [
            ['code_insee' => '35000', 'q' => 'rue', 'id_rue' => '12'],
            ['code_insee' => ['ignored'], 'q' => ['ignored'], 'id_rue' => ['ignored']],
            '35000', 'rue', '12',
        ];
    }

    public function testLibellesDelegateAndKeepResponseEnvelope(): void
    {
        $commune = ['NUMINSEE_COMMUNE' => '35238'];
        $rue = ['ID_RUE' => '12'];
        $service = $this->createMock(AdresseAutocompleteService::class);
        $service->expects($this->once())->method('getLibelleCommune')->with('35238')->willReturn($commune);
        $service->expects($this->once())->method('getLibelleRue')->with('12')->willReturn($rue);
        $controller = new AdresseController($service);

        $this->assertSame('{"response":{"NUMINSEE_COMMUNE":"35238"}}', $controller->getLibelleCommune('35238')->getContent());
        $this->assertSame('{"response":{"ID_RUE":"12"}}', $controller->getLibelleRue('12')->getContent());
    }
}
