<?php

namespace MarketDataApp\Endpoints;

use GuzzleHttp\Exception\GuzzleException;
use MarketDataApp\Client;
use MarketDataApp\Endpoints\Requests\Parameters;
use MarketDataApp\Endpoints\Responses\MutualFunds\Candles;
use MarketDataApp\Exceptions\ApiException;
use MarketDataApp\Traits\UniversalParameters;
use MarketDataApp\Traits\ValidatesInputs;

/**
 * MutualFunds class for handling mutual fund-related API endpoints.
 */
class MutualFunds
{

    use UniversalParameters;
    use ValidatesInputs;

    /** @var Client The Market Data API client instance. */
    private Client $client;

    /** @var string The base URL for mutual fund endpoints. */
    public const BASE_URL = "v1/funds/";

    /**
     * MutualFunds constructor.
     *
     * @param Client $client The Market Data API client instance.
     */
    public function __construct($client)
    {
        $this->client = $client;
    }

    /**
     * Get historical price candles for a mutual fund.
     *
     * @api
     * @link https://www.marketdata.app/docs/api/funds/candles API Documentation
     * @see  \MarketDataApp\Endpoints\Stocks::candles() For stock candles
     *
     * @example
     * // Get daily candles for a mutual fund
     * $candles = $client->mutual_funds->candles('VFINX', '2024-01-01', '2024-01-31');
     *
     * // Get weekly candles
     * $candles = $client->mutual_funds->candles('VFINX', '2023-01-01', '2023-12-31', 'W');
     *
     * // Get the 10 daily candles before 2024-01-31
     * $candles = $client->mutual_funds->candles('VFINX', to: '2024-01-31', countback: 10);
     *
     * @param string          $symbol     The mutual fund's ticker symbol.
     *
     * @param string|null     $from       The leftmost candle on a chart (inclusive). Give `from` or `countback`, not
     *                                    both. Accepted timestamp inputs: ISO 8601, unix, spreadsheet.
     *
     * @param string|null     $to         The rightmost candle on a chart (inclusive). With countback, the candles end
     *                                    before `to`. Accepted timestamp inputs: ISO 8601, unix, spreadsheet.
     *
     * @param string          $resolution The duration of each candle.
     *                                    - Minutely Resolutions: (minutely, 1, 3, 5, 15, 30, 45, ...)
     *                                    - Hourly Resolutions: (hourly, H, 1H, 2H, ...)
     *                                    - Daily Resolutions: (daily, D, 1D, 2D, ...)
     *                                    - Weekly Resolutions: (weekly, W, 1W, 2W, ...)
     *                                    - Monthly Resolutions: (monthly, M, 1M, 2M, ...)
     *                                    - Yearly Resolutions:(yearly, Y, 1Y, 2Y, ...)
     *
     * @param int|null        $countback  The number of candles to fetch before (to the left of) `to`, or the latest
     *                                    candles without `to`. Give `from` or `countback`, not both.
     *
     * @param Parameters|null $parameters Universal parameters for all methods (such as format).
     *
     * @return Candles
     * @throws GuzzleException|ApiException
     */
    public function candles(
        string $symbol,
        ?string $from = null,
        ?string $to = null,
        string $resolution = 'D',
        ?int $countback = null,
        ?Parameters $parameters = null
    ): Candles {
        // Validate inputs
        $this->validateNonEmptyString($symbol, 'symbol');
        $symbol = trim($symbol);
        $this->validateResolution($resolution);
        $this->validateDateRange($from, $to, $countback);
        $this->validateFromWithoutCountback($from, $countback);
        $this->validateFromOrCountback($from, $countback);

        return new Candles($this->execute("candles/{$resolution}/{$symbol}/",
            compact('from', 'to', 'countback'), $parameters
        ));
    }
}
