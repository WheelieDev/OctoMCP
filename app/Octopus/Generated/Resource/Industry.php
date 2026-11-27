<?php

namespace App\Octopus\Generated\Resource;

use App\Octopus\Generated\Requests\Industry\GridSupplyPoints;
use Saloon\Http\BaseResource;
use Saloon\Http\Response;

class Industry extends BaseResource
{
    /**
     * @param  int  $page  A page number within the paginated result set.
     */
    public function gridSupplyPoints(?int $page = null): Response
    {
        return $this->connector->send(new GridSupplyPoints($page));
    }
}
