<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\ProxyConfigurationService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProxyConfigurationServiceTest extends TestCase
{
    #[DataProvider('proxyConfigurations')]
    public function testApplyCurlOptions(bool $enabled, string $username): void
    {
        $proxy = new ProxyConfigurationService($enabled, 'HTTP', 8080, 'proxy.test', $username, 'password');
        $handle = curl_init();
        $this->assertInstanceOf(\CurlHandle::class, $handle);

        $proxy->applyCurlOptions($handle);

        $this->assertSame(0, curl_errno($handle));
    }

    public static function proxyConfigurations(): iterable
    {
        yield 'désactivé' => [false, ''];
        yield 'activé sans authentification' => [true, ''];
        yield 'activé avec authentification' => [true, 'user'];
    }
}
