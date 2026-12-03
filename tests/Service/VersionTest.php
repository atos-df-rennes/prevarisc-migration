<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Builder\VersionBuilder;
use App\VersionType\EnvironmentType;
use App\VersionType\GithubType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class VersionTest extends TestCase
{
    #[DataProvider('envProvider')]
    public function testFromEnv(string $branch, string $revision, string $expectedVersion): void
    {
        $version = $this->buildVersionBuilder($branch, $revision)->build();

        $this->assertInstanceOf(EnvironmentType::class, $version);
        $this->assertSame($expectedVersion, $version->version());
        $this->assertSame(VersionBuilder::REPO_URL.'/releases/tag/'.$expectedVersion, $version->link());
    }

    public static function envProvider(): \Iterator
    {
        yield 'version renseignee' => ['3.0', '0', 'v3.0.0'];
        // @fixme: devrait afficher v3.0 uniquement
        yield 'revision absente' => ['3.0', '', 'v3.0.'];
        yield 'branche zero non vide' => ['0', '1', 'v0.1'];
    }

    public function testEmptyBranchUsesGitVersion(): void
    {
        $version = $this->buildVersionBuilder('', '0')->build();

        $this->assertInstanceOf(GithubType::class, $version);
    }

    private function buildVersionBuilder(string $branch, string $revision): VersionBuilder
    {
        return new VersionBuilder(
            dirname(__DIR__, 2),
            $this->createStub(HttpClientInterface::class),
            $this->createStub(SerializerInterface::class),
            new NullLogger(),
            $branch,
            $revision
        );
    }
}
