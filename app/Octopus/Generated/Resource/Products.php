<?php

namespace App\Octopus\Generated\Resource;

use App\Octopus\Generated\Requests\Products\ElectricityTariffDayUnitRates;
use App\Octopus\Generated\Requests\Products\ElectricityTariffEvDeviceOffPeakUnitRates;
use App\Octopus\Generated\Requests\Products\ElectricityTariffEvDevicePeakUnitRates;
use App\Octopus\Generated\Requests\Products\ElectricityTariffNightUnitRates;
use App\Octopus\Generated\Requests\Products\ElectricityTariffStandardUnitRates;
use App\Octopus\Generated\Requests\Products\ElectricityTariffStandingCharges;
use App\Octopus\Generated\Requests\Products\GasTariffStandardUnitRates;
use App\Octopus\Generated\Requests\Products\GasTariffStandingCharges;
use App\Octopus\Generated\Requests\Products\Product;
use App\Octopus\Generated\Requests\Products\Products as ProductsRequest;
use Saloon\Http\BaseResource;
use Saloon\Http\Response;

class Products extends BaseResource
{
    /**
     * @param  string  $availableAt  Show products available for new agreements on the given datetime. Defaults to current datetime, effectively showing products that are currently available.
     * @param  bool  $isBusiness  Show only business products
     * @param  bool  $isGreen  Show only green products
     * @param  bool  $isPrepay  Show only pre-pay products
     * @param  bool  $isTracker  Show only tracker products
     * @param  bool  $isVariable  Show only variable products
     * @param  int  $page  A page number within the paginated result set.
     */
    public function products(
        ?string $availableAt = null,
        ?string $brand = null,
        ?bool $isBusiness = null,
        ?bool $isGreen = null,
        ?string $isHistorical = null,
        ?bool $isPrepay = null,
        ?bool $isTracker = null,
        ?bool $isVariable = null,
        ?int $page = null,
    ): Response {
        return $this->connector->send(new ProductsRequest($availableAt, $brand, $isBusiness, $isGreen, $isHistorical, $isPrepay, $isTracker, $isVariable, $page));
    }

    public function product(string $productCode): Response
    {
        return $this->connector->send(new Product($productCode));
    }

    /**
     * @param  int  $page  A page number within the paginated result set.
     * @param  int  $pageSize  Page size of returned results. Default is 100, maximum is 1500 to give up to a month of half-hourly prices.
     * @param  mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function electricityTariffDayUnitRates(
        string $productCode,
        string $tariffCode,
        ?int $page = null,
        ?int $pageSize = null,
        mixed $periodFrom = null,
        mixed $periodTo = null,
    ): Response {
        return $this->connector->send(new ElectricityTariffDayUnitRates($productCode, $tariffCode, $page, $pageSize, $periodFrom, $periodTo));
    }

    /**
     * @param  int  $page  A page number within the paginated result set.
     * @param  int  $pageSize  Page size of returned results. Default is 100, maximum is 1500 to give up to a month of half-hourly prices.
     * @param  mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function electricityTariffEvDeviceOffPeakUnitRates(
        string $productCode,
        string $tariffCode,
        ?int $page = null,
        ?int $pageSize = null,
        mixed $periodFrom = null,
        mixed $periodTo = null,
    ): Response {
        return $this->connector->send(new ElectricityTariffEvDeviceOffPeakUnitRates($productCode, $tariffCode, $page, $pageSize, $periodFrom, $periodTo));
    }

    /**
     * @param  int  $page  A page number within the paginated result set.
     * @param  int  $pageSize  Page size of returned results. Default is 100, maximum is 1500 to give up to a month of half-hourly prices.
     * @param  mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function electricityTariffEvDevicePeakUnitRates(
        string $productCode,
        string $tariffCode,
        ?int $page = null,
        ?int $pageSize = null,
        mixed $periodFrom = null,
        mixed $periodTo = null,
    ): Response {
        return $this->connector->send(new ElectricityTariffEvDevicePeakUnitRates($productCode, $tariffCode, $page, $pageSize, $periodFrom, $periodTo));
    }

    /**
     * @param  int  $page  A page number within the paginated result set.
     * @param  int  $pageSize  Page size of returned results. Default is 100, maximum is 1500 to give up to a month of half-hourly prices.
     * @param  mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function electricityTariffNightUnitRates(
        string $productCode,
        string $tariffCode,
        ?int $page = null,
        ?int $pageSize = null,
        mixed $periodFrom = null,
        mixed $periodTo = null,
    ): Response {
        return $this->connector->send(new ElectricityTariffNightUnitRates($productCode, $tariffCode, $page, $pageSize, $periodFrom, $periodTo));
    }

    /**
     * @param  int  $page  A page number within the paginated result set.
     * @param  int  $pageSize  Page size of returned results. Default is 100, maximum is 1500 to give up to a month of half-hourly prices.
     * @param  mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function electricityTariffStandardUnitRates(
        string $productCode,
        string $tariffCode,
        ?int $page = null,
        ?int $pageSize = null,
        mixed $periodFrom = null,
        mixed $periodTo = null,
    ): Response {
        return $this->connector->send(new ElectricityTariffStandardUnitRates($productCode, $tariffCode, $page, $pageSize, $periodFrom, $periodTo));
    }

    /**
     * @param  int  $page  A page number within the paginated result set.
     * @param  int  $pageSize  Page size of returned results. Default is 100, maximum is 1500 to give up to a month of half-hourly prices.
     * @param  mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function electricityTariffStandingCharges(
        string $productCode,
        string $tariffCode,
        ?int $page = null,
        ?int $pageSize = null,
        mixed $periodFrom = null,
        mixed $periodTo = null,
    ): Response {
        return $this->connector->send(new ElectricityTariffStandingCharges($productCode, $tariffCode, $page, $pageSize, $periodFrom, $periodTo));
    }

    /**
     * @param  int  $page  A page number within the paginated result set.
     * @param  int  $pageSize  Page size of returned results. Default is 100, maximum is 1500 to give up to a month of half-hourly prices.
     * @param  mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function gasTariffStandardUnitRates(
        string $productCode,
        string $tariffCode,
        ?int $page = null,
        ?int $pageSize = null,
        mixed $periodFrom = null,
        mixed $periodTo = null,
    ): Response {
        return $this->connector->send(new GasTariffStandardUnitRates($productCode, $tariffCode, $page, $pageSize, $periodFrom, $periodTo));
    }

    /**
     * @param  int  $page  A page number within the paginated result set.
     * @param  int  $pageSize  Page size of returned results. Default is 100, maximum is 1500 to give up to a month of half-hourly prices.
     * @param  mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function gasTariffStandingCharges(
        string $productCode,
        string $tariffCode,
        ?int $page = null,
        ?int $pageSize = null,
        mixed $periodFrom = null,
        mixed $periodTo = null,
    ): Response {
        return $this->connector->send(new GasTariffStandingCharges($productCode, $tariffCode, $page, $pageSize, $periodFrom, $periodTo));
    }
}
