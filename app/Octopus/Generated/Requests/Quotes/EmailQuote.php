<?php

namespace App\Octopus\Generated\Requests\Quotes;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Email Quote
 */
class EmailQuote extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function resolveEndpoint(): string
    {
        return "/v1/quotes/{$this->code}/products/{$this->productId}/";
    }

    public function __construct(
        protected string $code,
        protected string $productId,
    ) {}
}
