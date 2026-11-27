<?php

namespace App\Octopus\Generated\Requests\Products;

use DateTime;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Electricity Tariff Ev Device Off Peak Unit Rates
 */
class ElectricityTariffEvDeviceOffPeakUnitRates extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return "/v1/products/{$this->productCode}/electricity-tariffs/{$this->tariffCode}/ev-device-off-peak-unit-rates/";
    }

    /**
     * @param  null|int  $page  A page number within the paginated result set.
     * @param  null|int  $pageSize  Page size of returned results. Default is 100, maximum is 1500 to give up to a month of half-hourly prices.
     * @param  null|mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  null|mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function __construct(
        protected string $productCode,
        protected string $tariffCode,
        protected ?int $page = null,
        protected ?int $pageSize = null,
        protected mixed $periodFrom = null,
        protected mixed $periodTo = null,
    ) {}

    public function defaultQuery(): array
    {
        return array_filter([
            'page' => $this->page,
            'page_size' => $this->pageSize,
            'period_from' => $this->periodFrom,
            'period_to' => $this->periodTo,
        ]);
    }
}
