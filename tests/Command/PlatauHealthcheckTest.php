<?php

declare(strict_types=1);

namespace App\Tests\Command;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
#[Group('database')]
#[WithEnvironmentVariable('PISTE_CLIENT_ID', 'client-recette')]
#[WithEnvironmentVariable('PISTE_CLIENT_SECRET', 'secret-fictif')]
#[WithEnvironmentVariable('PLATAU_ID_ACTEUR_APPELANT', 'ACTEUR-TEST')]
#[WithEnvironmentVariable('PISTE_ACCESS_TOKEN_URL', 'https://oauth.example.test/token')]
#[WithEnvironmentVariable('PLATAU_URL', 'https://api.example.test/dau/')]
final class PlatauHealthcheckTest extends KernelTestCase
{
    private ApplicationTester $console;

    private MockHttpClient $http;

    protected function setUp(): void
    {
        $application = new Application(self::bootKernel());
        $application->setAutoExit(false);

        $this->console = new ApplicationTester($application);
        $this->http = new MockHttpClient([]);
        self::getContainer()->set('http_client.transport', $this->http);
    }

    public function testAliasVerifieLeServiceDistantEtLeSchemaLocal(): void
    {
        $response = $this->healthcheck();

        $this->assertSame(Command::SUCCESS, $this->console->run(['command' => 'healthcheck']), $this->console->getDisplay());
        $this->assertSame('GET', $response->getRequestMethod());
        $this->assertSame('https://api.example.test/dau/healthcheck', $response->getRequestUrl());
        $display = $this->console->getDisplay(true);
        $this->assertStringContainsString('client-recette', $display);
        $this->assertStringContainsString('ACTEUR-TEST', $display);
        $this->assertStringContainsString("[1/3] Plat'AU : OK\n[2/3] Connexion à la base Prevarisc : OK\n[3/3] Schéma de la base Prevarisc : OK", $display);
        $this->assertStringContainsString('Les trois contrôles ont réussi.', $display);
        $this->assertStringNotContainsString('secret-fictif', $display);
        $this->assertStringNotContainsString('jeton-recette', $display);
    }

    public function testEtatBddAbsentNeValidePasLaPlateforme(): void
    {
        $this->healthcheck(['etatGeneral' => true]);
        $this->assertSame(Command::FAILURE, $this->console->run(['command' => 'platau:healthcheck']));
        $this->assertStringContainsString('etatBdd', $this->console->getDisplay());
        $this->assertStringNotContainsString(' : OK', $this->console->getDisplay());
    }

    public function testRefusPisteInterromptLeDiagnostic(): void
    {
        $refus = new JsonMockResponse(['error' => 'invalid_client'], ['http_code' => 401]);
        $this->http->setResponseFactory([$refus]);
        $this->assertSame(Command::FAILURE, $this->console->run(['command' => 'healthcheck']));
        $this->assertSame('https://oauth.example.test/token', $refus->getRequestUrl());
        $this->assertStringContainsString('PISTE : authentification refusée', $this->console->getDisplay());
        $this->assertStringNotContainsString(' : OK', $this->console->getDisplay());
    }

    /** @return iterable<string, array{string, string}> */
    public static function erreursLocales(): iterable
    {
        yield 'base inaccessible' => ['fetchOne', '[2/3] Base de données Prevarisc déconnectée.'];
        yield 'schéma incompatible' => ['executeQuery', '[3/3] Base de données Prevarisc incompatible.'];
    }

    #[DataProvider('erreursLocales')]
    public function testSignaleLEtapeLocaleEnEchec(string $method, string $diagnostic): void
    {
        $db = $this->createStub(Connection::class);
        $db->method($method)->willThrowException(new Exception('détail technique'));
        self::getContainer()->set('doctrine.dbal.default_connection', $db);
        $this->healthcheck();

        $this->assertSame(Command::FAILURE, $this->console->run(['command' => 'healthcheck']));
        $display = $this->console->getDisplay(true);
        $this->assertStringContainsString("Plat'AU : OK\n", $display);
        $this->assertStringContainsString($diagnostic, $display);
        $this->assertStringNotContainsString('Les trois contrôles ont réussi.', $display);
    }

    /** @param array<string, bool> $etat */
    private function healthcheck(array $etat = ['etatGeneral' => true, 'etatBdd' => true]): JsonMockResponse
    {
        $response = new JsonMockResponse($etat);
        $this->http->setResponseFactory([new JsonMockResponse(['access_token' => 'jeton-recette']), $response]);

        return $response;
    }
}
