<?php

namespace App\Octopus\Generated\Requests\Accounts;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Business Tariff Renewal
 */
class BusinessTariffRenewal extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function resolveEndpoint(): string
    {
        return "/v1/accounts/{$this->accountNumber}/tariff-renewal/";
    }

    /**
     * @param  string  $accountNumber  Number of the account
     */
    public function __construct(
        protected string $accountNumber,
    ) {}
}
