<?php

namespace App\Octopus\Generated\Requests\Products;

use DateTime;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Products
 */
class Products extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/v1/products/';
    }

    /**
     * @param  null|string  $availableAt  Show products available for new agreements on the given datetime. Defaults to current datetime, effectively showing products that are currently available.
     * @param  null|bool  $isBusiness  Show only business products
     * @param  null|bool  $isGreen  Show only green products
     * @param  null|bool  $isPrepay  Show only pre-pay products
     * @param  null|bool  $isTracker  Show only tracker products
     * @param  null|bool  $isVariable  Show only variable products
     * @param  null|int  $page  A page number within the paginated result set.
     */
    public function __construct(
        protected ?string $availableAt = null,
        protected ?string $brand = null,
        protected ?bool $isBusiness = null,
        protected ?bool $isGreen = null,
        protected ?string $isHistorical = null,
        protected ?bool $isPrepay = null,
        protected ?bool $isTracker = null,
        protected ?bool $isVariable = null,
        protected ?int $page = null,
    ) {}

    public function defaultQuery(): array
    {
        return array_filter([
            'available_at' => $this->availableAt,
            'brand' => $this->brand,
            'is_business' => $this->isBusiness,
            'is_green' => $this->isGreen,
            'is_historical' => $this->isHistorical,
            'is_prepay' => $this->isPrepay,
            'is_tracker' => $this->isTracker,
            'is_variable' => $this->isVariable,
            'page' => $this->page,
        ]);
    }
}
