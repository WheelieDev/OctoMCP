<?php

namespace App\Octopus\Generated\Requests\Meta;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Open Api Schema
 *
 * OpenApi3 schema for this API. Format can be selected via content negotiation.
 *
 * - YAML:
 * application/vnd.oai.openapi
 * - JSON: application/vnd.oai.openapi+json
 */
class OpenApiSchema extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/external-events/schema/';
    }

    public function __construct(
        protected ?string $format = null,
    ) {}

    public function defaultQuery(): array
    {
        return array_filter(['format' => $this->format]);
    }
}
