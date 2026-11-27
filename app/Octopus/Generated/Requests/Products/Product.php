<?php

namespace App\Octopus\Generated\Requests\Products;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Product
 */
class Product extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return "/v1/products/{$this->productCode}/";
    }

    public function __construct(
        protected string $productCode,
    ) {}
}
