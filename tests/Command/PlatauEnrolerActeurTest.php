<?php

declare(strict_types=1);

namespace App\Tests\Command;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

#[WithEnvironmentVariable('PISTE_CLIENT_ID', 'client-recette')]
#[WithEnvironmentVariable('PISTE_CLIENT_SECRET', 'secret-fictif')]
#[WithEnvironmentVariable('PLATAU_ID_ACTEUR_APPELANT', '')]
#[WithEnvironmentVariable('PISTE_ACCESS_TOKEN_URL', 'https://oauth.example.test/token')]
#[WithEnvironmentVariable('PLATAU_URL', 'https://api.example.test/v13/dau/')]
final class PlatauEnrolerActeurTest extends KernelTestCase
{
    private const array OPTIONS = ['--designation' => 'SDIS-Test', '--mail' => 'contact@example.test', '--siren' => '012345678'];

    public function testCreeUnServiceSansActeurAppelant(): void
    {
        $response = new JsonMockResponse(['servicesConsultables' => [['idActeur' => 'ACT-TEST']]]);
        $tester = $this->console(new MockHttpClient([new JsonMockResponse(['access_token' => 'jeton-recette', 'expires_in' => 3600]), $response]));

        $this->assertSame(Command::SUCCESS, $tester->run(['command' => 'platau:enroler-acteur'] + self::OPTIONS), $tester->getDisplay());
        $this->assertStringContainsString('ACT-TEST', $tester->getDisplay());
        $this->assertSame('POST', $response->getRequestMethod());
        $this->assertSame('https://api.example.test/v13/dau/enrolement/acteurs', $response->getRequestUrl());
        $options = $response->getRequestOptions();
        $this->assertContains('Authorization: Bearer jeton-recette', $options['headers']);
        $this->assertArrayNotHasKey('id-acteur-appelant', $options['normalized_headers']);
        $this->assertSame(['servicesConsultables' => [[
            'txLibelleServiceConsultable' => 'SDIS-Test',
            'mail' => 'contact@example.test',
            'siren' => '012345678',
            'txLogicielActeur' => 'Prevarisc',
            'txVersionLogiciel' => '3',
            'txVersionPLATAU' => '13',
        ]]], json_decode($options['body'], true, flags: \JSON_THROW_ON_ERROR));
    }

    /** @return iterable<string, array{string, string}> */
    public static function optionsInvalides(): iterable
    {
        yield 'espace' => ['--designation', 'SDIS Test'];
        yield 'accent' => ['--designation', 'SDIS-Testé'];
        yield 'courriel vide' => ['--mail', ''];
        yield 'SIREN vide' => ['--siren', ''];
    }

    #[DataProvider('optionsInvalides')]
    public function testRefuseAvantToutAppel(string $option, string $valeur): void
    {
        $transport = new MockHttpClient(fn (): never => $this->fail('Aucun appel HTTP attendu.'));
        $tester = $this->console($transport);
        $this->assertSame(Command::INVALID, $tester->run(['command' => 'enroler-acteur', $option => $valeur] + self::OPTIONS));
        $this->assertStringContainsString($option, $tester->getDisplay());
    }

    /** @return iterable<string, array{MockResponse, string}> */
    public static function echecs(): iterable
    {
        yield 'refus' => [new JsonMockResponse([], ['http_code' => 403]), 'HTTP 403'];
        yield 'indisponibilité' => [new JsonMockResponse([], ['http_code' => 503]), 'HTTP 503'];
        yield 'réponse perdue' => [new MockResponse('', ['error' => 'connexion interrompue']), "Impossible de communiquer avec Plat'AU"];
        yield 'service non identifié' => [new JsonMockResponse(['servicesConsultables' => [[]]]), 'pas été confirmé'];
        $erreurs = [
            ['attribut' => 'mail', 'libErreur' => 'format invalide'],
            ['attribut' => 'siren', 'libErreur' => 'service inconnu'],
        ];
        yield 'erreurs avec acteur' => [new JsonMockResponse(['servicesConsultables' => [['idActeur' => 'ACT-TEST', 'erreurs' => $erreurs]]]), "Plat'AU a renvoyé l'acteur ACT-TEST avec des erreurs.\nmail : format invalide\nsiren : service inconnu"];
        yield 'erreurs sans acteur' => [new JsonMockResponse(['servicesConsultables' => [['erreurs' => $erreurs]]]), "pas été confirmé par Plat'AU.\nmail : format invalide\nsiren : service inconnu"];
    }

    #[DataProvider('echecs')]
    public function testNeConfirmeNiNeRejoueUneCreationEnEchec(MockResponse $response, string $diagnostic): void
    {
        $appels = 0;
        $transport = new MockHttpClient(function () use (&$appels, $response): MockResponse {
            return match (++$appels) {
                1 => new JsonMockResponse(['access_token' => 'jeton-recette', 'expires_in' => 3600]),
                2 => $response,
                default => $this->fail("L'enrôlement ne doit pas être rejoué."),
            };
        });
        $tester = $this->console($transport);
        $this->assertSame(Command::FAILURE, $tester->run(['command' => 'enroler-acteur'] + self::OPTIONS));
        $this->assertStringContainsString($diagnostic, $tester->getDisplay());
        $this->assertStringNotContainsString('Acteur enrôlé', $tester->getDisplay());
        $this->assertSame(2, $appels);
    }

    private function console(MockHttpClient $transport): ApplicationTester
    {
        $kernel = self::bootKernel();
        self::getContainer()->set('cache.platau_consultation_tokens', new ArrayAdapter());
        self::getContainer()->set('http_client.transport', $transport);
        $application = new Application($kernel);
        $application->setAutoExit(false);

        return new ApplicationTester($application);
    }
}
