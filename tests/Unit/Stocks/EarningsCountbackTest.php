<?php

namespace MarketDataApp\Tests\Unit\Stocks;

use Carbon\Carbon;
use GuzzleHttp\Psr7\Response;
use MarketDataApp\Endpoints\Responses\Stocks\Earnings;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The `to` that Stocks::earnings() sends with a countback (#123).
 *
 * Without `to`, `from` or `date`, API v1 serves its default earnings window, today to today + 3 years, and
 * countback keeps the last N rows of that window. A bare countback must therefore carry `to` = today in
 * US/Eastern to reach past reports.
 */
class EarningsCountbackTest extends StocksTestCase
{
    /**
     * Mock response: FROM real API output (captured on 2026-11-30, GET /v1/stocks/earnings/AAPL/?countback=4&to=2026-11-30)
     */
    private const EARNINGS_RESPONSE = [
        's'              => 'ok',
        'symbol'         => ['AAPL', 'AAPL', 'AAPL', 'AAPL'],
        'fiscalYear'     => [2026, 2026, 2026, 2026],
        'fiscalQuarter'  => [1, 2, 3, 4],
        'date'           => [1767157200, 1774929600, 1782792000, 1790740800],
        'reportDate'     => [1769662800, 1777521600, 1785384000, 1793595600],
        'reportTime'     => ['after close', 'after close', 'after close', 'after close'],
        'currency'       => ['USD', 'USD', 'USD', null],
        'reportedEPS'    => [2.84, 2.01, 2.02, 2.05],
        'estimatedEPS'   => [2.67, 1.94, 1.88, 1.98],
        'surpriseEPS'    => [0.17, 0.07, 0.14, 0.07],
        'surpriseEPSpct' => [0.0637, 0.0361, 0.0745, 0.0354],
        'updated'        => [1795496400, 1795496400, 1795496400, 1795496400],
    ];

    /** @var array Requests captured by the Guzzle history middleware. */
    private array $history = [];

    private string $originalTimezone;

    protected function setUp(): void
    {
        $this->originalTimezone = date_default_timezone_get();
        parent::setUp();
        $this->history = [];
        $this->setMockResponsesWithHistory(
            [new Response(200, [], json_encode(self::EARNINGS_RESPONSE))],
            $this->history
        );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        date_default_timezone_set($this->originalTimezone);
        parent::tearDown();
    }

    /**
     * The query of the one request sent, as an associative array.
     */
    private function sentQuery(): array
    {
        $this->assertCount(1, $this->history);
        parse_str($this->history[0]['request']->getUri()->getQuery(), $query);
        return $query;
    }

    /**
     * Instants around midnight in New York, in standard and in daylight time, with the New York date of each.
     */
    public static function clockProvider(): array
    {
        return [
            'midday EST'                              => ['2026-11-30T15:00:00Z', '2026-11-30'],
            'UTC is already tomorrow, EST is not'     => ['2026-12-01T04:59:59Z', '2026-11-30'],
            'midnight EST'                            => ['2026-12-01T05:00:00Z', '2026-12-01'],
            'UTC is already tomorrow, EDT is not'     => ['2026-07-01T03:59:59Z', '2026-06-30'],
            'midnight EDT'                            => ['2026-07-01T04:00:00Z', '2026-07-01'],
        ];
    }

    /**
     * A bare countback sends `to` = today's date in US/Eastern.
     */
    #[DataProvider('clockProvider')]
    public function testEarnings_bareCountback_sendsTodayInEasternAsTo(string $now, string $expectedTo): void
    {
        Carbon::setTestNow(Carbon::parse($now));

        $response = $this->client->stocks->earnings('AAPL', countback: 4);

        $this->assertInstanceOf(Earnings::class, $response);
        $this->assertCount(4, $response->earnings);
        $query = $this->sentQuery();
        $this->assertSame('4', $query['countback']);
        $this->assertSame($expectedTo, $query['to']);
        $this->assertArrayNotHasKey('from', $query);
        $this->assertArrayNotHasKey('date', $query);
    }

    /**
     * PHP's default time zone does not move the date: New York decides it.
     */
    public function testEarnings_bareCountback_ignoresPhpDefaultTimezone(): void
    {
        date_default_timezone_set('Pacific/Kiritimati');
        Carbon::setTestNow(Carbon::parse('2026-11-30T15:00:00Z'));

        $this->client->stocks->earnings('AAPL', countback: 4);

        $this->assertSame('2026-11-30', $this->sentQuery()['to']);
    }

    /**
     * A caller's own `to` stays as the caller gave it.
     */
    public function testEarnings_countbackWithTo_keepsCallersTo(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30T15:00:00Z'));

        $this->client->stocks->earnings('AAPL', to: '2024-12-31', countback: 4);

        $query = $this->sentQuery();
        $this->assertSame('2024-12-31', $query['to']);
        $this->assertSame('4', $query['countback']);
    }

    /**
     * A countback with `from` sends no `to`.
     */
    public function testEarnings_countbackWithFrom_sendsNoTo(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30T15:00:00Z'));

        $this->client->stocks->earnings('AAPL', from: '2024-01-01', countback: 4);

        $query = $this->sentQuery();
        $this->assertSame('2024-01-01', $query['from']);
        $this->assertSame('4', $query['countback']);
        $this->assertArrayNotHasKey('to', $query);
    }

    /**
     * A countback with `date` sends no `to`.
     */
    public function testEarnings_countbackWithDate_sendsNoTo(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30T15:00:00Z'));

        $this->client->stocks->earnings('AAPL', countback: 4, date: '2026-11-02');

        $query = $this->sentQuery();
        $this->assertSame('2026-11-02', $query['date']);
        $this->assertSame('4', $query['countback']);
        $this->assertArrayNotHasKey('to', $query);
    }

    /**
     * A call without countback sends no `to`: the API's upcoming-earnings window stays the default.
     */
    public function testEarnings_noCountback_sendsNoTo(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30T15:00:00Z'));

        $this->client->stocks->earnings('AAPL');

        $query = $this->sentQuery();
        $this->assertArrayNotHasKey('to', $query);
        $this->assertArrayNotHasKey('countback', $query);
    }
}
