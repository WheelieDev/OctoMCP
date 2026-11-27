<?php

namespace App\Octopus\GraphQL;

/**
 * The smart meter devices (ESME for electricity, GSME for gas) on each of the
 * account's current meters. Their device IDs are what smartMeterTelemetry takes.
 */
class RetrieveSmartDevices extends GraphQLRequest
{
    public function __construct(protected readonly string $accountNumber) {}

    protected function document(): string
    {
        return <<<'GRAPHQL'
            query RetrieveSmartDevices($accountNumber: String!) {
              account(accountNumber: $accountNumber) {
                electricityAgreements(active: true) {
                  meterPoint {
                    mpan
                    meters(includeInactive: false) {
                      serialNumber
                      smartImportElectricityMeter { deviceId }
                      smartExportElectricityMeter { deviceId }
                    }
                  }
                }
                gasAgreements(active: true) {
                  meterPoint {
                    mprn
                    meters(includeInactive: false) {
                      serialNumber
                      smartGasMeter { deviceId }
                    }
                  }
                }
              }
            }
            GRAPHQL;
    }

    protected function variables(): array
    {
        return ['accountNumber' => $this->accountNumber];
    }
}
