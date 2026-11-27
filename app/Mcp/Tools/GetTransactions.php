<?php

namespace App\Mcp\Tools;

use App\Energy\Billing;
use App\Energy\EnergyAccount;
use App\Energy\EnergyException;
use App\Energy\Period;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_transactions')]
#[Description('Lists what was posted to the user\'s Octopus account, newest first: charges for energy (with the kWh and standing charges they cover), payments such as direct debits, credits such as the Warm Home Discount, and refunds. Amounts are in pounds and always positive; charges and refunds reduce the balance, payments and credits increase it. Each has the balance after it. Totals leave out reversed transactions.')]
#[IsReadOnly]
class GetTransactions extends OctopusTool
{
    private const MAX_DAYS = 1096;

    private const DEFAULT_LIMIT = 50;

    private const MAX_LIMIT = 500;

    public function __construct(private readonly Billing $billing) {}

    protected function respond(Request $request, EnergyAccount $account): Response|ResponseFactory
    {
        $limit = self::optionalInt($request, 'limit') ?? self::DEFAULT_LIMIT;

        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw new EnergyException('"limit" must be from 1 to '.self::MAX_LIMIT.'.');
        }

        $period = Period::ofDays($request->get('from'), $request->get('to') ?? CarbonImmutable::today(Period::TIMEZONE)->toDateString(), defaultDays: 92, maxDays: self::MAX_DAYS);

        return Response::structured([
            'posted_from' => $period->from->toDateString(),
            'posted_to' => $period->to->subDay()->toDateString(),
            ...$this->billing->transactions($account, $period, $limit),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->format('date')->description('First posting date, as YYYY-MM-DD. Defaults to three months before "to".'),
            'to' => $schema->string()->format('date')->description('Last posting date, inclusive, as YYYY-MM-DD. Defaults to today. The range can be up to three years.'),
            'limit' => $schema->integer()->description('The most transactions to return, from 1 to 500. Defaults to 50; "more_not_shown" says whether there were more.'),
        ];
    }
}
