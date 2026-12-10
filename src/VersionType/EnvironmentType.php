<?php

namespace App\VersionType;

use App\Builder\VersionBuilder;
use App\Dto\GithubApi;
use Composer\Semver\Comparator;
use Psr\Log\LoggerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class EnvironmentType implements VersionType
{
    public function __construct(
        private HttpClientInterface $client,
        private SerializerInterface $serializer,
        private LoggerInterface $logger,
        private string $branch,
        private string $revision
    ) {
    }

    public function version(): string
    {
        return 'v'.$this->branch.'.'.$this->revision;
    }

    public function link(): string
    {
        return VersionBuilder::REPO_URL.'/releases/tag/'.$this->version();
    }

    public function isUpToDate(): bool
    {
        try {
            $githubApiResponse = $this->client->request('GET', VersionBuilder::REPO_API_URL.'/git/refs/tags')->getContent();
        } catch (\Exception $exception) {
            $this->logger->notice("La vérification des tags sur le dépôt n'a pas pu être effectuée : {message}", [
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);

            return true;
        }

        $githubApiResponseToDto = $this->serializer->deserialize($githubApiResponse, GithubApi::class.'[]', 'json');

        $tagRefs = array_map(fn ($tag) => $tag->ref(), $githubApiResponseToDto);
        $latestTagRef = end($tagRefs);

        if (false === $latestTagRef) {
            throw new \Exception('Aucune référence trouvée.');
        }

        $latestTag = explode('/', (string) $latestTagRef);
        $latestTag = end($latestTag);

        return Comparator::equalTo($latestTag, $this->version());
    }
}
