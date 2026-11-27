<?php

namespace App\Octopus\Generated\Requests\ElectricityMeterPoints;

use DateTime;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Electricity Consumption
 *
 * List consumption for a meter
 * ----------------------------
 *
 * Return a list of consumption values for
 * half-hour periods for a given meter-point and
 * meter.
 *
 * Unit of measurement:
 *
 * - Electricity meters:
 * kWh
 * - SMETS1 Secure gas meters: kWh
 * - SMETS2 gas meters: m^3
 *
 * .. warning::
 *     Half-hourly
 * consumption data is only available for smart meters. Requests for consumption data
 *     for non-smart
 * meters will return an empty response payload.
 *
 * Request::
 *
 *     GET
 * /v1/electricity-meter-points/{mpan}/meters/{serial_number}/consumption/
 *     GET
 * /v1/gas-meter-points/{mprn}/meters/{serial_number}/consumption/
 *
 * Arguments:
 *     ``mpan / mprn``
 *
 * The electricity meter-point's MPAN or gas meter-point's MPRN.
 *
 *     ``serial_number``
 *        The
 * meter's serial number.
 *
 * Parameters:
 *     ``period_from`` (*datetime, optional*)
 *         Show
 * consumption from the given datetime (inclusive). This parameter can
 *         be provided on its
 * own.
 *
 *     ``period_to`` (*datetime, optional*)
 *         Show consumption to the given datetime
 * (exclusive). This parameter also
 *         requires providing the `period_from` parameter to create a
 * range.
 *
 *     ``page_size`` (*int, optional*)
 *         Page size of returned results.  Default is 100,
 * maximum is 25,000 to give a
 *         full year of half-hourly consumption details.
 *
 *     ``order_by``
 * (*string, optional*)
 *         Ordering of results returned.  Default is that results are returned in
 *
 * reverse order from latest available figure.
 *         Valid values:
 *         * 'period', to give
 * results ordered forward.
 *         * '-period', (default), to give results ordered from most recent
 * backwards.
 *
 *     ``group_by`` (string, optional)
 *         Aggregates consumption over a specified time
 * period. A day is considered to start and end at midnight in the
 *         server's timezone. The
 * default is that consumption is returned in half-hour periods.
 *         Accepted values are:
 *         *
 * 'hour'
 *         * 'day'
 *         * 'week'
 *         * 'month'
 *         * 'quarter'
 *
 * Response:
 *
 * A ``200
 * OK`` response with:
 *
 * .. code-block:: json
 *
 *     {
 *         "count": 48,
 *         "next": null,
 *
 * "previous": null,
 *         "results": [
 *             {
 *                 "consumption": 0.063,
 *
 * "interval_start": "2018-05-19T00:30:00+0100",
 *                 "interval_end":
 * "2018-05-19T01:00:00+0100"
 *             },
 *             {
 *                 "consumption": 0.071,
 *
 * "interval_start": "2018-05-19T00:00:00+0100",
 *                 "interval_end":
 * "2018-05-19T00:30:00+0100"
 *             },
 *             {
 *                 "consumption": 0.073,
 *
 * "interval_start": "2018-05-18T23:30:00+0100",
 *                 "interval_end":
 * "2018-05-18T00:00:00+0100"
 *             }
 *         ]
 *     }
 */
class ElectricityConsumption extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return "/v1/electricity-meter-points/{$this->mpan}/meters/{$this->serialNumber}/consumption/";
    }

    /**
     * @param  null|string  $groupBy  Aggregates consumption over a specified time period. A day is considered to start and end at midnight in the server’s timezone. The default is that consumption is returned in half-hour periods. Accepted values are: * ‘hour’ * ‘day’ * ‘week’ * ‘month’ * ‘quarter’.
     * @param  null|int  $page  A page number within the paginated result set.
     * @param  null|int  $pageSize  Page size of returned results. Default is 100, maximum is 25000 to give a full year of half-hourly consumption details.
     * @param  null|mixed  $periodFrom  Show results from the given datetime (inclusive). This parameter can be provided on its own.
     * @param  null|mixed  $periodTo  Show results up to the given datetime (exclusive). You must also provide the period_from parameter in order to create a range.
     */
    public function __construct(
        protected string $mpan,
        protected string $serialNumber,
        protected ?string $groupBy = null,
        protected ?int $page = null,
        protected ?int $pageSize = null,
        protected mixed $periodFrom = null,
        protected mixed $periodTo = null,
    ) {}

    public function defaultQuery(): array
    {
        return array_filter([
            'group_by' => $this->groupBy,
            'page' => $this->page,
            'page_size' => $this->pageSize,
            'period_from' => $this->periodFrom,
            'period_to' => $this->periodTo,
        ]);
    }
}
