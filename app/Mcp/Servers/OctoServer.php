<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CompareTariffs;
use App\Mcp\Tools\GetAccountBalance;
use App\Mcp\Tools\GetBills;
use App\Mcp\Tools\GetConsumption;
use App\Mcp\Tools\GetCost;
use App\Mcp\Tools\GetLiveUsage;
use App\Mcp\Tools\GetMyMeters;
use App\Mcp\Tools\GetPrices;
use App\Mcp\Tools\GetTransactions;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Octo MCP')]
#[Version('0.0.1')]
#[Instructions('Answers questions about the signed-in user\'s Octopus Energy account in the UK: their meters, energy use, costs, tariff prices, whether another Octopus tariff would be cheaper, and their balance, bills and payments. Start with get_my_meters to find the meter_id the other tools take. Readings come from smart meters and usually run up to the end of yesterday; get_live_usage has today\'s readings, down to the last few seconds, for users with an Octopus Home Mini. Money is in pounds and prices in pence per kWh, including VAT.')]
class OctoServer extends Server
{
    protected array $tools = [
        GetMyMeters::class,
        GetConsumption::class,
        GetCost::class,
        GetPrices::class,
        GetLiveUsage::class,
        GetAccountBalance::class,
        GetBills::class,
        GetTransactions::class,
        CompareTariffs::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
