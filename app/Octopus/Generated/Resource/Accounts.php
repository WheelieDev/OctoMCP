<?php

namespace App\Octopus\Generated\Resource;

use App\Octopus\Generated\Requests\Accounts\BusinessTariffRenewal;
use App\Octopus\Generated\Requests\Accounts\CreateAccount;
use Saloon\Http\BaseResource;
use Saloon\Http\Response;

class Accounts extends BaseResource
{
    public function createAccount(): Response
    {
        return $this->connector->send(new CreateAccount);
    }

    /**
     * @param  string  $accountNumber  Number of the account
     */
    public function businessTariffRenewal(string $accountNumber): Response
    {
        return $this->connector->send(new BusinessTariffRenewal($accountNumber));
    }
}
