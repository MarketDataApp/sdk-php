<?php

namespace MarketDataApp\Tests\Unit;

use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use MarketDataApp\Client;
use MarketDataApp\Tests\Traits\MockResponses;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The countback forms that candles, earnings, market status and news send (#125).
 *
 * The API counts back from `to`, or from now without `to`. It ignores `countback` when `from` is given on candles,
 * fund candles, earnings and market status, and returns every row from `from` to today.
 */
class CountbackWindowTest extends TestCase
{
    use MockResponses;

    /**
     * Mock response: FROM real API output (captured on 2026-11-30, GET /v1/stocks/candles/D/AAPL/?to=2024-01-31&countback=3)
     */
    private const STOCK_CANDLES = [
        's' => 'ok',
        't' => [1706245200, 1706504400, 1706590800],
        'o' => [191.7843, 189.5533, 188.497],
        'h' => [192.2681, 189.7408, 189.3459],
        'l' => [189.4842, 187.1544, 185.0713],
        'c' => [189.958, 189.2768, 185.6341],
        'v' => [44594011, 47145622, 55859370],
    ];

    /**
     * Mock response: FROM real API output (captured on 2026-11-30, GET /v1/funds/candles/D/VFINX/?to=2024-01-31&countback=3)
     */
    private const FUND_CANDLES = [
        's' => 'ok',
        't' => [1706245200, 1706504400, 1706590800],
        'o' => [451.53, 454.94, 454.7],
        'h' => [451.53, 454.94, 454.7],
        'l' => [451.53, 454.94, 454.7],
        'c' => [451.53, 454.94, 454.7],
    ];

    private Client $client;

    /** @var array Requests captured by the Guzzle history middleware. */
    private array $history = [];

    protected function setUp(): void
    {
        $this->saveMarketDataTokenState();
        $this->clearMarketDataToken();
        $this->client = new Client('');
        $this->history = [];
    }

    protected function tearDown(): void
    {
        $this->restoreMarketDataTokenState();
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
     * Candle calls with countback and no from, and the query each one must send.
     */
    public static function countbackWithoutFromProvider(): array
    {
        return [
            'stock candles, countback alone' => [
                fn (Client $client) => $client->stocks->candles('AAPL', countback: 3),
                self::STOCK_CANDLES,
                ['countback' => '3'],
            ],
            'stock candles, to and countback' => [
                fn (Client $client) => $client->stocks->candles('AAPL', to: '2024-01-31', countback: 3),
                self::STOCK_CANDLES,
                ['to' => '2024-01-31', 'countback' => '3'],
            ],
            'stock intraday candles, to and countback' => [
                fn (Client $client) => $client->stocks->candles('AAPL', to: '2024-01-31', resolution: '5', countback: 3),
                self::STOCK_CANDLES,
                ['to' => '2024-01-31', 'countback' => '3'],
            ],
            'fund candles, countback alone' => [
                fn (Client $client) => $client->mutual_funds->candles('VFINX', countback: 3),
                self::FUND_CANDLES,
                ['countback' => '3'],
            ],
            'fund candles, to and countback' => [
                fn (Client $client) => $client->mutual_funds->candles('VFINX', to: '2024-01-31', countback: 3),
                self::FUND_CANDLES,
                ['to' => '2024-01-31', 'countback' => '3'],
            ],
        ];
    }

    /**
     * Countback works on candles without from, and the SDK adds no from or to.
     */
    #[DataProvider('countbackWithoutFromProvider')]
    public function testCandles_countbackWithoutFrom_sendsTheCallersWindow(
        callable $call,
        array $mockedResponse,
        array $expectedWindow
    ): void {
        $this->setMockResponsesWithHistory([new Response(200, [], json_encode($mockedResponse))], $this->history);

        $response = $call($this->client);

        $this->assertCount(3, $response->candles);
        $query = $this->sentQuery();
        $window = array_intersect_key($query, array_flip(['from', 'to', 'countback']));
        ksort($window);
        ksort($expectedWindow);
        $this->assertSame($expectedWindow, $window);
    }

    /**
     * Calls with from and countback on the endpoints where the API ignores countback next to from.
     */
    public static function fromWithCountbackProvider(): array
    {
        return [
            'stock candles' => [fn (Client $client) => $client->stocks->candles('AAPL', '2024-01-02', countback: 3)],
            'fund candles' => [fn (Client $client) => $client->mutual_funds->candles('VFINX', '2024-01-02', countback: 3)],
            'earnings' => [fn (Client $client) => $client->stocks->earnings('AAPL', from: '2024-01-01', countback: 2)],
            'market status' => [fn (Client $client) => $client->markets->status(from: '2026-11-01', countback: 3)],
        ];
    }

    /**
     * From with countback throws before any request: the API would ignore countback.
     */
    #[DataProvider('fromWithCountbackProvider')]
    public function testFromWithCountback_throwsAndSendsNothing(callable $call): void
    {
        $this->setMockResponsesWithHistory([new Response(200, [], json_encode(self::STOCK_CANDLES))], $this->history);

        try {
            $call($this->client);
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Cannot use both `from` and `countback`', $e->getMessage());
        }
        $this->assertCount(0, $this->history);
    }

    /**
     * Candle calls with neither from nor countback.
     */
    public static function noFromNoCountbackProvider(): array
    {
        return [
            'stock candles' => [fn (Client $client) => $client->stocks->candles('AAPL')],
            'fund candles' => [fn (Client $client) => $client->mutual_funds->candles('VFINX')],
        ];
    }

    /**
     * Candles need from or countback.
     */
    #[DataProvider('noFromNoCountbackProvider')]
    public function testCandles_noFromNoCountback_throwsAndSendsNothing(callable $call): void
    {
        $this->setMockResponsesWithHistory([new Response(200, [], json_encode(self::STOCK_CANDLES))], $this->history);

        try {
            $call($this->client);
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('`from` or `countback` is required.', $e->getMessage());
        }
        $this->assertCount(0, $this->history);
    }

    /**
     * A positional from keeps working on candles.
     */
    public function testStockCandles_positionalFromAndTo_sendsBoth(): void
    {
        $this->setMockResponsesWithHistory([new Response(200, [], json_encode(self::STOCK_CANDLES))], $this->history);

        $this->client->stocks->candles('AAPL', '2024-01-26', '2024-01-30');

        $query = $this->sentQuery();
        $this->assertSame('2024-01-26', $query['from']);
        $this->assertSame('2024-01-30', $query['to']);
        $this->assertArrayNotHasKey('countback', $query);
    }

    /**
     * News keeps from with countback: the API applies countback there.
     */
    public function testNews_fromWithCountback_sendsBoth(): void
    {
        // Mock response: NOT from real API output (uses synthetic/test data)
        $news = [
            's' => 'ok',
            'symbol' => ['AAPL'],
            'headline' => ['Headline'],
            'content' => ['Content'],
            'source' => ['https://example.com/article'],
            'publicationDate' => [1796014800],
        ];
        $this->setMockResponsesWithHistory([new Response(200, [], json_encode($news))], $this->history);

        $this->client->stocks->news('AAPL', from: '2026-11-01', countback: 2);

        $query = $this->sentQuery();
        $this->assertSame('2026-11-01', $query['from']);
        $this->assertSame('2', $query['countback']);
    }
}
