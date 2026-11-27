<?php

namespace App\Octopus;

use App\Enums\Fuel;
use App\Octopus\Generated\Resource\Accounts;
use App\Octopus\Generated\Resource\ElectricityMeterPoints;
use App\Octopus\Generated\Resource\GasMeterPoints;
use App\Octopus\Generated\Resource\Industry;
use App\Octopus\Generated\Resource\Meta;
use App\Octopus\Generated\Resource\Products;
use App\Octopus\Generated\Resource\Quotes;
use App\Octopus\Generated\Resource\Voice;
use App\Octopus\Requests\RetrieveAccount;
use Saloon\Contracts\Authenticator;
use Saloon\Http\Auth\BasicAuthenticator;
use Saloon\Http\Connector;
use Saloon\Http\Response;
use Saloon\Traits\Plugins\AcceptsJson;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;
use Saloon\Traits\Plugins\HasTimeout;

/**
 * Octopus's REST API, authenticated as one customer by their API key, or
 * anonymously (no key) for the public endpoints such as products and tariffs.
 *
 * The resources come from the SDK generated from Octopus's OpenAPI spec
 * (tools/saloon-sdk-generator/generate-octopus-sdk); this connector replaces
 * the generated one, which has no base URL.
 */
class OctopusConnector extends Connector
{
    use AcceptsJson;
    use AlwaysThrowOnErrors;
    use HasTimeout;

    protected int $connectTimeout = 5;

    protected int $requestTimeout = 15;

    public function __construct(protected readonly ?string $apiKey = null) {}

    public function resolveBaseUrl(): string
    {
        return config('services.octopus.url');
    }

    /**
     * Octopus rejects a wrong key even on public endpoints, so send none without one.
     */
    protected function defaultAuth(): ?Authenticator
    {
        return $this->apiKey === null ? null : new BasicAuthenticator($this->apiKey, '');
    }

    /**
     * Octopus documents this endpoint but leaves it out of its OpenAPI spec.
     */
    public function retrieveAccount(string $accountNumber): Response
    {
        return $this->send(new RetrieveAccount($accountNumber));
    }

    /**
     * A meter's readings, from the electricity or gas endpoint by its fuel.
     */
    public function consumption(Fuel $fuel, string $pointNumber, string $serialNumber, ?string $groupBy = null, ?int $page = null, ?int $pageSize = null, ?string $periodFrom = null, ?string $periodTo = null): Response
    {
        return $fuel === Fuel::Electricity
            ? $this->electricityMeterPoints()->electricityConsumption($pointNumber, $serialNumber, $groupBy, $page, $pageSize, $periodFrom, $periodTo)
            : $this->gasMeterPoints()->gasConsumption($pointNumber, $serialNumber, $groupBy, $page, $pageSize, $periodFrom, $periodTo);
    }

    /**
     * A one-rate tariff's unit rates, from the electricity or gas endpoint by its fuel.
     */
    public function standardUnitRates(TariffCode $tariff, ?int $page = null, ?int $pageSize = null, ?string $periodFrom = null, ?string $periodTo = null): Response
    {
        return $tariff->fuel === Fuel::Electricity
            ? $this->products()->electricityTariffStandardUnitRates($tariff->productCode, $tariff->code, $page, $pageSize, $periodFrom, $periodTo)
            : $this->products()->gasTariffStandardUnitRates($tariff->productCode, $tariff->code, $page, $pageSize, $periodFrom, $periodTo);
    }

    /**
     * A tariff's standing charges, from the electricity or gas endpoint by its fuel.
     */
    public function standingCharges(TariffCode $tariff, ?int $page = null, ?int $pageSize = null, ?string $periodFrom = null, ?string $periodTo = null): Response
    {
        return $tariff->fuel === Fuel::Electricity
            ? $this->products()->electricityTariffStandingCharges($tariff->productCode, $tariff->code, $page, $pageSize, $periodFrom, $periodTo)
            : $this->products()->gasTariffStandingCharges($tariff->productCode, $tariff->code, $page, $pageSize, $periodFrom, $periodTo);
    }

    public function accounts(): Accounts
    {
        return new Accounts($this);
    }

    public function electricityMeterPoints(): ElectricityMeterPoints
    {
        return new ElectricityMeterPoints($this);
    }

    public function gasMeterPoints(): GasMeterPoints
    {
        return new GasMeterPoints($this);
    }

    public function industry(): Industry
    {
        return new Industry($this);
    }

    public function meta(): Meta
    {
        return new Meta($this);
    }

    public function products(): Products
    {
        return new Products($this);
    }

    public function quotes(): Quotes
    {
        return new Quotes($this);
    }

    public function voice(): Voice
    {
        return new Voice($this);
    }
}
