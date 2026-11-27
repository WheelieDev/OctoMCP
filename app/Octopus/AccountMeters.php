<?php

namespace App\Octopus;

use Illuminate\Support\Collection;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Exceptions\Request\Statuses\ForbiddenException;
use Saloon\Exceptions\Request\Statuses\NotFoundException;
use Saloon\Exceptions\Request\Statuses\UnauthorizedException;

/**
 * Looks up the meters on an Octopus account, which also proves that the API
 * key and account number belong together.
 */
class AccountMeters
{
    /**
     * @return Collection<int, OctopusMeter>
     *
     * @throws OctopusCredentialsRejected when Octopus refuses the key or cannot find the account with it
     * @throws RequestException|FatalRequestException when Octopus cannot be reached or errors
     */
    public function lookUp(string $apiKey, string $accountNumber): Collection
    {
        try {
            return (new OctopusConnector($apiKey))->retrieveAccount($accountNumber)->dto();
        } catch (UnauthorizedException|ForbiddenException|NotFoundException $exception) {
            throw new OctopusCredentialsRejected(previous: $exception);
        }
    }
}
