<?php

namespace App\Octopus\Generated\Requests\Meta;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Order Management Open Api Schema
 *
 * Base OpenAPI schema endpoint that filters URL patterns by namespace.
 *
 * Subclasses must define
 * ``schema_namespaces`` to control which URL
 * namespaces appear in the generated schema.
 */
class OrderManagementOpenApiSchema extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/v2/orders/schema/';
    }

    public function __construct(
        protected ?string $format = null,
    ) {}

    public function defaultQuery(): array
    {
        return array_filter(['format' => $this->format]);
    }
}
