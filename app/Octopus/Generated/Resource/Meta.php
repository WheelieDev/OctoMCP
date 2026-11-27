<?php

namespace App\Octopus\Generated\Resource;

use App\Octopus\Generated\Requests\Meta\DataImportOpenApiSchema;
use App\Octopus\Generated\Requests\Meta\ExternalClientHealthCheck;
use App\Octopus\Generated\Requests\Meta\OpenApiSchema;
use App\Octopus\Generated\Requests\Meta\OrderManagementOpenApiSchema;
use Saloon\Http\BaseResource;
use Saloon\Http\Response;

class Meta extends BaseResource
{
    public function dataImportOpenApiSchema(?string $format = null): Response
    {
        return $this->connector->send(new DataImportOpenApiSchema($format));
    }

    public function externalClientHealthCheck(): Response
    {
        return $this->connector->send(new ExternalClientHealthCheck);
    }

    public function openApiSchema(?string $format = null): Response
    {
        return $this->connector->send(new OpenApiSchema($format));
    }

    public function orderManagementOpenApiSchema(?string $format = null): Response
    {
        return $this->connector->send(new OrderManagementOpenApiSchema($format));
    }
}
