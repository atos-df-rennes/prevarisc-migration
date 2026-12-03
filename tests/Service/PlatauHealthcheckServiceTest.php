<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Constant\Platau\HealthcheckErrorSource;
use App\Service\PlatauHealthcheckService;
use App\Service\ProxyConfigurationService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Tests unitaires pour PlatauHealthcheckService.
 *
 * La méthode executeHealthcheck() repose sur cURL et le système de fichiers.
 * Les scénarios testés ici couvrent les chemins qui n'ont pas besoin de cURL :
 * configuration absente (fichiers inexistants) → prevariscError.
 *
 * Les scénarios dépendant de cURL (appels réseau réels) sont couverts en intégration.
 */
final class PlatauHealthcheckServiceTest extends TestCase
{
    /**
     * Crée une instance du service avec des chemins de fichiers inexistants,
     * ce qui simule l'absence de configuration Plat'AU.
     */
    private function buildService(string $platauPath = '', ?LoggerInterface $logger = null): PlatauHealthcheckService
    {
        $proxy = $this->createStub(ProxyConfigurationService::class);
        $proxy->method('getCurlOptions')->willReturn([]);

        return new PlatauHealthcheckService(
            'platau.config.json',
            sys_get_temp_dir().DIRECTORY_SEPARATOR.'prevarisc-test-inexistant',
            'test',
            $logger ?? new NullLogger(),
            $proxy,
            $platauPath
        );
    }

    #[DataProvider('platauPathProvider')]
    public function testUsesInjectedPlatauPath(string $platauPath, string $expectedDirectory): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with("Le fichier de configuration Plat'AU est introuvable : ".$expectedDirectory.DIRECTORY_SEPARATOR.'platau.config.json');

        $this->buildService($platauPath, $logger);
    }

    public static function platauPathProvider(): \Iterator
    {
        $defaultDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'prevarisc-passerelle-platau';
        $customDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'prevarisc-test-passerelle-inexistante';

        yield 'configured' => [$customDirectory, $customDirectory];
        yield 'empty' => ['', $defaultDirectory];
        yield 'zero' => ['0', $defaultDirectory];
    }

    public function testReturnsPrevariscErrorWhenConfigFileMissing(): void
    {
        $service = $this->buildService();

        $result = $service->executeHealthcheck();

        $this->assertFalse($result->isSuccess());
        $this->assertSame(HealthcheckErrorSource::PREVARISC, $result->getErrorSource());
        $this->assertNotNull($result->getMessage());
        $this->assertNull($result->getMaintenanceInfo());
        $this->assertNull($result->getVersionInfo());
    }

    public function testPrevariscErrorMessageMentionsLogs(): void
    {
        $service = $this->buildService();

        $result = $service->executeHealthcheck();

        // Le message doit guider l'utilisateur vers la documentation
        $this->assertStringContainsString('Veuillez consulter les logs', (string) $result->getMessage());
    }

    public function testResultIsJsonSerializable(): void
    {
        $service = $this->buildService();

        $result = $service->executeHealthcheck();
        $json = json_encode($result);

        $this->assertNotFalse($json);

        $data = json_decode($json, true);

        $this->assertArrayHasKey('success', $data);
        $this->assertArrayHasKey('errorSource', $data);
        $this->assertArrayHasKey('message', $data);
        $this->assertArrayHasKey('version', $data);
        $this->assertArrayHasKey('maintenance', $data);
    }
}
