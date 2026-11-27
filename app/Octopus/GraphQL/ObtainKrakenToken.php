<?php

namespace App\Octopus\GraphQL;

/**
 * Swaps the customer's API key for a Kraken token (a JWT that lasts about
 * an hour), which authenticates the other GraphQL requests.
 */
class ObtainKrakenToken extends GraphQLRequest
{
    public function __construct(protected readonly string $apiKey) {}

    public function needsKrakenToken(): bool
    {
        return false;
    }

    protected function document(): string
    {
        return <<<'GRAPHQL'
            mutation ObtainKrakenToken($apiKey: String!) {
              obtainKrakenToken(input: { APIKey: $apiKey }) {
                token
                payload
              }
            }
            GRAPHQL;
    }

    protected function variables(): array
    {
        return ['apiKey' => $this->apiKey];
    }
}
