<?php

namespace App\Octopus\Generated\Resource;

use App\Octopus\Generated\Requests\Quotes\CreateQuote;
use App\Octopus\Generated\Requests\Quotes\EmailQuote;
use Saloon\Http\BaseResource;
use Saloon\Http\Response;

class Quotes extends BaseResource
{
    public function createQuote(): Response
    {
        return $this->connector->send(new CreateQuote);
    }

    public function emailQuote(string $code, string $productId): Response
    {
        return $this->connector->send(new EmailQuote($code, $productId));
    }
}
