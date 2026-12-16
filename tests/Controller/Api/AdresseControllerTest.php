<?php

declare(strict_types=1);

namespace App\Tests\Controller\Api;

use App\Controller\Api\AdresseController;
use App\Repository\EtablissementAdresseRepository;
use App\Service\CommuneAutocompleteService;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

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

    public function testGetCommunesPassesEmptyQueryToServiceAndReturnsEmptyEnvelope(): void
    {
        $communeAutocompleteService = $this->createMock(CommuneAutocompleteService::class);
        $communeAutocompleteService->expects($this->once())
            ->method('search')
            ->with('', 50)
            ->willReturn([]);

        $controller = new AdresseController(
            $this->createStub(Connection::class),
            $this->createStub(EtablissementAdresseRepository::class),
            $communeAutocompleteService,
        );

        $content = $controller->getCommunes()->getContent();

        $this->assertIsString($content);
        $this->assertSame(['response' => []], json_decode($content, true, flags: JSON_THROW_ON_ERROR));
    }
}
