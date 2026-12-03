<?php

declare(strict_types=1);

namespace App\Platau;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

abstract readonly class PlatauApiReader
{
    public function __construct(
        #[Autowire(service: 'platau.client')] private HttpClientInterface $platauClient,
        private PisteTokenProvider $tokens,
        private PlatauHttp $http,
        #[Autowire(env: 'PLATAU_ID_ACTEUR_APPELANT')] protected string $actorId,
    ) {
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<array-key, mixed>
     */
    protected function read(string $method, string $path, array $options): array
    {
        return $this->authenticatedRequest($method, $path, $options, ConsultationRetryStrategy::MAX_RETRIES);
    }

    /**
     * @param array<string, mixed> $criteria
     *
     * @return \Generator<int, mixed>
     */
    protected function consultationRows(array $criteria, int $pageSize, \RuntimeException $error): \Generator
    {
        yield from $this->paginatedRows('consultations/recherche', [
            'query' => ['colonneTri' => 'DT_LIMITE_DE_REPONSE', 'sensTri' => 'DESC', 'nbElementsParPage' => $pageSize],
            'json' => $criteria,
        ], $error);
    }

    /**
     * @param array{query: array<string, mixed>, json: array<string, mixed>} $options
     *
     * @return \Generator<int, mixed>
     */
    protected function paginatedRows(string $path, array $options, \RuntimeException $error): \Generator
    {
        $page = 0;
        do {
            $options['query']['numeroPage'] = $page;
            $data = $this->read('POST', $path, $options);
            $pages = $data['nombrePages'] ?? null;
            $rows = $data['resultats'] ?? null;
            if (!empty($data['erreur']) || !is_int($pages) || $pages < 0 || !is_array($rows) || !array_is_list($rows)) {
                throw $error;
            }

            yield from $rows;
        } while (++$page < $pages);
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return array<array-key, mixed>
     */
    protected function postOnce(string $path, array $payload, bool $actorRequired = true): array
    {
        // Une réponse perdue ne signifie pas que l'écriture a échoué. Seul un 401 permet un nouvel envoi.
        return $this->authenticatedRequest('POST', $path, ['json' => $payload], 0, 200, $actorRequired);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<array-key, mixed>
     */
    private function authenticatedRequest(string $method, string $path, array $options, int $maxRetries, ?int $expectedStatus = null, bool $actorRequired = true): array
    {
        if ($actorRequired && '' === $this->actorId) {
            throw new PlatauException("L'identifiant de l'acteur Plat'AU appelant doit être configuré.");
        }

        $token = $this->tokens->token();
        try {
            $response = $this->request($method, $path, $options, $token, $maxRetries);
            if (401 === $response->getStatusCode()) {
                $this->tokens->invalidate();
                $used = $response->getInfo('retry_count');
                $remaining = $maxRetries - (is_int($used) ? $used : 0);
                $response = $this->request($method, $path, $options, $this->tokens->token(), $remaining);
                if (401 === $response->getStatusCode()) {
                    $this->tokens->invalidate();
                }
            }

            return $this->http->json($response, "Plat'AU", $expectedStatus);
        } catch (TransportExceptionInterface) {
            throw new PlatauException("Impossible de communiquer avec Plat'AU.");
        }
    }

    /** @param array<string, mixed> $options */
    private function request(string $method, string $path, array $options, #[\SensitiveParameter] string $token, int $maxRetries): ResponseInterface
    {
        $client = $this->platauClient->withOptions(['auth_bearer' => $token] + $this->http->options());

        return $client->request($method, $path, [
            'headers' => '' === $this->actorId ? [] : ['Id-Acteur-Appelant' => $this->actorId],
            'extra' => ['trace_content' => false],
            'max_retries' => $maxRetries,
        ] + $options);
    }
}
