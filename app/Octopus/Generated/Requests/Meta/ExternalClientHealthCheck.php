<?php

namespace App\Octopus\Generated\Requests\Meta;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * External Client Health Check
 *
 * Healthcheck endpoint for external clients.
 *
 * When called, this API will return a 200 status and
 * increment a metric.
 *
 * This endpoint allows clients to implement a healthcheck that is also
 * supported
 * by monitoring on the Kraken side.
 */
class ExternalClientHealthCheck extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/external-client-healthcheck/';
    }

    public function __construct() {}
}
