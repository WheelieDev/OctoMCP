<?php

namespace App\Octopus\GraphQL;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * One query or mutation against Octopus's Kraken GraphQL API, sent through
 * OctopusGraphQLConnector::fetch(), which returns its `data`.
 */
abstract class GraphQLRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function resolveEndpoint(): string
    {
        return '/v1/graphql/';
    }

    abstract protected function document(): string;

    /**
     * @return array<string, mixed>
     */
    protected function variables(): array
    {
        return [];
    }

    /**
     * Whether the request needs the customer's Kraken token.
     */
    public function needsKrakenToken(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return ['query' => $this->document(), 'variables' => (object) $this->variables()];
    }
}
