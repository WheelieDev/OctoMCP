<?php

namespace App\Octopus\Generated\Requests\ElectricityMeterPoints;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Electricity Meter Point
 */
class ElectricityMeterPoint extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return "/v1/electricity-meter-points/{$this->mpan}/";
    }

    public function __construct(
        protected string $mpan,
    ) {}
}
