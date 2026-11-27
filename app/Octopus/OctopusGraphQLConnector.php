<?php

namespace App\Octopus;

use App\Octopus\GraphQL\GraphQLError;
use App\Octopus\GraphQL\GraphQLRequest;
use App\Octopus\GraphQL\ObtainKrakenToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Saloon\Http\Connector;
use Saloon\Http\PendingRequest;
use Saloon\Traits\Plugins\AcceptsJson;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;
use Saloon\Traits\Plugins\HasTimeout;

/**
 * Octopus's Kraken GraphQL API, which has what the REST API lacks, such as
 * live readings from an Octopus Home Mini.
 *
 * It authenticates with a Kraken token obtained with the customer's API key.
 * The token is cached (encrypted) until shortly before it expires, and a new
 * one is fetched once if Octopus says the cached one has expired.
 */
class OctopusGraphQLConnector extends Connector
{
    use AcceptsJson;
    use AlwaysThrowOnErrors;
    use HasTimeout;

    protected int $connectTimeout = 5;

    protected int $requestTimeout = 15;

    /** How long before its expiry a cached token is replaced. */
    private const TOKEN_EXPIRY_MARGIN_SECONDS = 300;

    public function __construct(protected readonly string $apiKey) {}

    public function resolveBaseUrl(): string
    {
        return config('services.octopus.url');
    }

    public function boot(PendingRequest $pendingRequest): void
    {
        $request = $pendingRequest->getRequest();

        if ($request instanceof GraphQLRequest && $request->needsKrakenToken()) {
            $pendingRequest->headers()->add('Authorization', $this->krakenToken());
        }
    }

    /**
     * Sends the request and returns its `data`.
     *
     * @return array<string, mixed>
     *
     * @throws GraphQLError when Octopus answers with errors
     */
    public function fetch(GraphQLRequest $request): array
    {
        try {
            return $this->dataFrom($request);
        } catch (GraphQLError $error) {
            if (! $request->needsKrakenToken() || ! $error->isExpiredToken()) {
                throw $error;
            }

            Cache::forget($this->tokenCacheKey());

            return $this->dataFrom($request);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function dataFrom(GraphQLRequest $request): array
    {
        $response = $this->send($request);

        if (filled($response->json('errors'))) {
            throw GraphQLError::fromErrors($response->json('errors'));
        }

        return $response->json('data') ?? [];
    }

    private function krakenToken(): string
    {
        $cached = Cache::get($this->tokenCacheKey());

        if (is_string($cached)) {
            return Crypt::decryptString($cached);
        }

        $result = $this->dataFrom(new ObtainKrakenToken($this->apiKey))['obtainKrakenToken'] ?? [];
        $token = (string) ($result['token'] ?? '');

        if ($token === '') {
            throw new GraphQLError(null, 'Octopus returned no Kraken token.');
        }

        $expiresAt = (int) ($result['payload']['exp'] ?? 0);
        $ttl = $expiresAt - now()->getTimestamp() - self::TOKEN_EXPIRY_MARGIN_SECONDS;

        if ($ttl > 0) {
            Cache::put($this->tokenCacheKey(), Crypt::encryptString($token), $ttl);
        }

        return $token;
    }

    private function tokenCacheKey(): string
    {
        return 'octopus:kraken-token:'.hash('sha256', $this->apiKey);
    }
}
