<?php

declare(strict_types=1);

namespace App\Tests\Platau;

use App\Platau\AvisApi;
use App\Platau\PisteTokenProvider;
use App\Platau\PlatauException;
use App\Platau\PlatauHttp;
use App\Service\ProxyConfigurationService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;

final class AvisApiTest extends TestCase
{
    public static function invalidDates(): iterable
    {
        yield 'jour inexistant' => ['2025-02-29'];
        yield 'format incomplet' => ['2025-1-01'];
        yield 'date avec suffixe' => ['2025-01-01T00:00:00'];
    }

    #[DataProvider('invalidDates')]
    public function testResentOpinionRejectsInvalidDate(string $date): void
    {
        $http = new PlatauHttp(new ProxyConfigurationService(false, '0', 0, '', '', ''));
        $client = new MockHttpClient([]);
        $tokens = new PisteTokenProvider($client, $http, new ArrayAdapter(), 'client', 'secret', 'https://piste.test/token', 'test');
        $api = new AvisApi($client, $tokens, $http, 'actor');

        $this->expectException(PlatauException::class);
        $this->expectExceptionMessageIsOrContains("Date d'avis incorrecte.");
        $api->opinion('C', 1, [], [], 'to_export', $date);
    }

    public function testOpinionRejectsNonTransmissibleCommission(): void
    {
        $http = new PlatauHttp(new ProxyConfigurationService(false, '0', 0, '', '', ''));
        $client = new MockHttpClient([]);
        $tokens = new PisteTokenProvider($client, $http, new ArrayAdapter(), 'client', 'secret', 'https://piste.test/token', 'test');
        $api = new AvisApi($client, $tokens, $http, 'actor');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Avis de commission non transmissible.');
        $api->opinion('C', 3, [], [], null, null);
    }
}
