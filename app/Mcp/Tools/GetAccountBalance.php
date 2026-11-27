<?php

namespace App\Mcp\Tools;

use App\Energy\Billing;
use App\Energy\EnergyAccount;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_account_balance')]
#[Description('Gets the user\'s Octopus account balance in pounds (positive means in credit, negative means they owe Octopus), anything overdue, the balance Octopus expects in a year at the current payments, the top-up it recommends if any, the current billing period and the active payment schedule, such as the monthly direct debit.')]
#[IsReadOnly]
class GetAccountBalance extends OctopusTool
{
    public function __construct(private readonly Billing $billing) {}

    protected function respond(Request $request, EnergyAccount $account): Response|ResponseFactory
    {
        return Response::structured($this->billing->balance($account));
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
