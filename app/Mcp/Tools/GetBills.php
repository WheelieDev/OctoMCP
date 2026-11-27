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

#[Name('get_bills')]
#[Description('Lists the bills (statements) Octopus issued to the user, newest first: the dates each covers, opening and closing balance, charges, VAT and credits in pounds, the payment due date and a link to the PDF that works for about an hour. Use get_transactions for the individual charges and payments.')]
#[IsReadOnly]
class GetBills extends OctopusTool
{
    private const MAX_DAYS = 1096;

    private const DEFAULT_LIMIT = 12;

    private const MAX_LIMIT = 50;

    public function __construct(private readonly Billing $billing) {}

    protected function respond(Request $request, EnergyAccount $account): Response|ResponseFactory
    {
        $limit = self::optionalInt($request, 'limit') ?? self::DEFAULT_LIMIT;

        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw new EnergyException('"limit" must be from 1 to '.self::MAX_LIMIT.'.');
        }

        $period = Period::ofDays($request->get('from'), $request->get('to') ?? CarbonImmutable::today(Period::TIMEZONE)->toDateString(), defaultDays: 366, maxDays: self::MAX_DAYS);

        return Response::structured([
            'issued_from' => $period->from->toDateString(),
            'issued_to' => $period->to->subDay()->toDateString(),
            ...$this->billing->bills($account, $period, $limit),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->format('date')->description('Earliest issue date, as YYYY-MM-DD. Defaults to a year before "to".'),
            'to' => $schema->string()->format('date')->description('Latest issue date, inclusive, as YYYY-MM-DD. Defaults to today. The range can be up to three years.'),
            'limit' => $schema->integer()->description('The most bills to return, from 1 to 50. Defaults to 12.'),
        ];
    }
}
