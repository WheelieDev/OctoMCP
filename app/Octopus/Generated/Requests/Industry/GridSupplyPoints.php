<?php

namespace App\Octopus\Generated\Requests\Industry;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Grid Supply Points
 */
class GridSupplyPoints extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/v1/industry/grid-supply-points/';
    }

    /**
     * @param  null|int  $page  A page number within the paginated result set.
     */
    public function __construct(
        protected ?int $page = null,
    ) {}

    public function defaultQuery(): array
    {
        return array_filter(['page' => $this->page]);
    }
}
