<?php

namespace App\Octopus\Generated\Resource;

use App\Octopus\Generated\Requests\ElectricityMeterPoints\ElectricityConsumption;
use App\Octopus\Generated\Requests\ElectricityMeterPoints\ElectricityMeterPoint;
use Saloon\Http\BaseResource;
use Saloon\Http\Response;

class ElectricityMeterPoints extends BaseResource
{
    public function electricityMeterPoint(string $mpan): Response
    {
        return $this->connector->send(new ElectricityMeterPoint($mpan));
    }

    /**
     * @param  string  $groupBy  Aggregates consumption over a specified time period. A day is considered to start and end at midnight in the server’s timezone. The default is that consumption is returned in half-hour periods. Accepted values are: * ‘hour’ * ‘day’ * ‘week’ * ‘month’ * ‘quarter’.
     * @param  int  $page  A page number within the paginated result set.
     * @param  int  $pageSize  Page size of returned results. Default is 100, maximum is 25000 to give a full year of half-hourly consumption details.
     * @param  mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function electricityConsumption(
        string $mpan,
        string $serialNumber,
        ?string $groupBy = null,
        ?int $page = null,
        ?int $pageSize = null,
        mixed $periodFrom = null,
        mixed $periodTo = null,
    ): Response {
        return $this->connector->send(new ElectricityConsumption($mpan, $serialNumber, $groupBy, $page, $pageSize, $periodFrom, $periodTo));
    }
}
