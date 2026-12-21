# Stock Candles (PHP SDK)

Retrieve historical price candles (OHLCV data) for any supported stock symbol.

## Making Requests

Use the `candles()` method on the `stocks` resource to fetch stock candles. The method supports multiple output formats and automatically handles large date ranges by splitting them into year-long chunks and fetching them concurrently:

| Output Format | Return Type | Description                                                               |
|---------------|-------------|---------------------------------------------------------------------------|
| **JSON**      | `Candles`   | Returns a Candles object containing an array of Candle objects (default). |
| **CSV**       | `Candles`   | Returns a Candles object with CSV data accessible via `getCsv()`.         |
| **HTML**      | `Candles`   | Returns a Candles object with HTML data accessible via `getHtml()`.       |

> [!WARNING]
> **[HTML Not Yet Available]**
>
> `Format::HTML` is included for forward compatibility, but HTML responses are not currently implemented by the Market Data API.

<a name="candles"></a>
## candles

```php
public function candles(
    string $symbol,
    ?string $from = null,
    ?string $to = null,
    string $resolution = 'D',
    ?int $countback = null,
    bool $extended = false,
    ?bool $adjust_splits = null,
    ?Parameters $parameters = null,
    bool $premarket = false,
    bool $regular = true,
    bool $postmarket = false,
    bool $overnight = false
): Candles
```

Fetches historical candles (OHLCV) data for a stock symbol. Supports various timeframes (minutely, hourly, daily, weekly, monthly, yearly) and automatically handles large date ranges by splitting them into year-long chunks and fetching them concurrently.

### Parameters

- `symbol` (string)

  The stock symbol for which to fetch candles data (e.g., "AAPL", "MSFT").

- `from` (string, optional)

  The start date for the candle data (inclusive). Give `from` or `countback`, not both. Accepted formats: ISO 8601 (`2024-01-01`), Unix timestamp, or spreadsheet serial number.

- `to` (string, optional)

  The end date for the candle data (inclusive). With `countback`, the candles end before `to`. Accepted formats: ISO 8601, Unix timestamp, or spreadsheet serial number.

- `resolution` (string, optional)

  The granularity of the candle data. Defaults to `"D"` (daily).
  - **Minutely:** `1`, `3`, `5`, `15`, `30`, `45`, `minutely`
  - **Hourly:** `H`, `1H`, `2H`, `hourly`
  - **Daily:** `D`, `1D`, `2D`, `daily`
  - **Weekly:** `W`, `1W`, `2W`, `weekly`
  - **Monthly:** `M`, `1M`, `2M`, `monthly`
  - **Yearly:** `Y`, `1Y`, `2Y`, `yearly`

- `countback` (int, optional)

  Number of candles to return before (to the left of) `to`, or the latest candles when `to` is omitted. Give `from` or `countback`, not both: the SDK throws `InvalidArgumentException` when both are given.

- `extended` (bool, optional)

  Whether to include all trading sessions (overnight, pre-market, regular and post-market) in intraday candles. Defaults to `false`. Daily, weekly, monthly and yearly resolutions never return extended hours candles. Cannot be combined with `premarket: true`, `postmarket: true`, `overnight: true` or `regular: false`.

- `adjust_splits` (bool, optional)

  Whether to adjust for stock splits. Daily candles default to `true`, intraday candles default to `false`. Uses API alias `adjustsplits`.

- `parameters` ([Parameters](https://www.marketdata.app/docs/sdk/php/parameters), optional)

  Universal parameters for customizing the output format. See [Parameters](https://www.marketdata.app/docs/sdk/php/parameters) for details.

- `premarket` (bool, optional)

  Include the pre-market session (04:00 to 09:30 ET). Defaults to `false`.

- `regular` (bool, optional)

  Include the regular session (09:30 to 16:00 ET, or to the early close). Defaults to `true`. Set it to `false` to return only the other sessions that you select.

- `postmarket` (bool, optional)

  Include the post-market session (16:00 to 20:00 ET, or from the early close to 17:00 ET). Defaults to `false`.

- `overnight` (bool, optional)

  Include the overnight session (21:00 to 04:00 ET). Defaults to `false`.

### Session Parameters

`premarket`, `regular`, `postmarket` and `overnight` select the intraday sessions that the candles cover. They give finer control than `extended`.

- **Defaults:** `regular` is `true` and the other three are `false`, so a call without them returns the regular session only. The SDK sends a session parameter only when it differs from its default.
- **Intraday only:** a session parameter that differs from its default throws `InvalidArgumentException` with a daily, weekly, monthly or yearly resolution.
- **Not with `extended`:** a session parameter that differs from its default throws `InvalidArgumentException` with `extended: true`.
- **At least one session:** the API rejects a request that selects no session, for example `regular: false` alone.
- **Overnight dates:** when the overnight session is selected (`overnight: true` or `extended: true`), the candles of a trading date start at 21:00 ET on the calendar day before it (Sunday for Monday). A date-only `from` or `to` selects trading dates, so `from: '2026-12-07'` includes the Sunday 21:00 ET candles. A timestamp stays an instant.
- Overnight trading is a comparatively recent addition, so older dates return no overnight candles.

### Returns

- `Candles`

  A Candles response object containing the candle data, or an error status if no data is available.

### Notes

- For intraday resolutions (minutely/hourly), large date ranges spanning more than 1 year are automatically split into year-long chunks and fetched concurrently (up to 50 concurrent requests). Every chunk carries the same session parameters.
- The `from` date is inclusive (leftmost candle on a chart).
- The `to` date is inclusive (rightmost candle on a chart).
- If requesting CSV format with date ranges > 1 year, the `filename` parameter cannot be used.

### Example (JSON)

```php
<?php

use MarketDataApp\Client;

$client = new Client();

// Get daily stock candles (default)
$candles = $client->stocks->candles(
    symbol: 'AAPL',
    from: '2024-01-01',
    to: '2024-01-31'
);

// Access individual candle data
foreach ($candles->candles as $candle) {
    echo "Date: " . $candle->timestamp->format('Y-m-d') . "\n";
    echo "Open: $" . $candle->open . "\n";
    echo "High: $" . $candle->high . "\n";
    echo "Low: $" . $candle->low . "\n";
    echo "Close: $" . $candle->close . "\n";
    echo "Volume: " . number_format($candle->volume) . "\n\n";
}
```

**Output**

```
Date: 2024-01-02
Open: $187.15
High: $188.44
Low: $183.89
Close: $185.64
Volume: 82,488,700

Date: 2024-01-03
Open: $184.22
High: $185.88
Low: $183.43
Close: $184.25
Volume: 58,414,500
...
```

### Example (Intraday)

```php
<?php

use MarketDataApp\Client;

$client = new Client();

// Get 5-minute candles with extended hours
$candles = $client->stocks->candles(
    symbol: 'AAPL',
    from: '2024-01-15',
    to: '2024-01-15',
    resolution: '5',
    extended: true
);

echo "Found " . count($candles->candles) . " candles\n";

// Access the first few candles
foreach (array_slice($candles->candles, 0, 3) as $candle) {
    echo $candle->timestamp->format('Y-m-d H:i') . ": $" . $candle->close . "\n";
}
```

### Example (Sessions)

```php
<?php

use MarketDataApp\Client;

$client = new Client();

// Pre-market session only (04:00-09:30 ET)
$premarket = $client->stocks->candles(
    symbol: 'AAPL',
    from: '2024-01-03 04:00',
    to: '2024-01-03 09:29',
    resolution: '5',
    premarket: true,
    regular: false
);

// Regular session plus the post-market session (16:00-20:00 ET)
$postmarket = $client->stocks->candles(
    symbol: 'AAPL',
    from: '2024-01-03 09:30',
    to: '2024-01-03 20:00',
    resolution: '15',
    postmarket: true
);

// Overnight session only (21:00-04:00 ET). The date-only `from` and `to` select the
// trading date 2026-12-07 (a Monday), whose overnight session starts on Sunday at 21:00 ET.
$overnight = $client->stocks->candles(
    symbol: 'AAPL',
    from: '2026-12-07',
    to: '2026-12-07',
    resolution: '15',
    regular: false,
    overnight: true
);
```

### Example (CSV)

```php
<?php

use MarketDataApp\Client;
use MarketDataApp\Endpoints\Requests\Parameters;
use MarketDataApp\Enums\Format;

$client = new Client();

// Get stock candles as CSV
$candles = $client->stocks->candles(
    symbol: 'AAPL',
    from: '2024-01-01',
    to: '2024-01-31',
    parameters: new Parameters(format: Format::CSV)
);

// Access the raw CSV data
$csv = $candles->getCsv();
echo $csv;
```

**Output**

```
t,o,h,l,c,v
1704204000,187.15,188.44,183.89,185.64,82488700
1704290400,184.22,185.88,183.43,184.25,58414500
...
```

### Example (Countback)

```php
<?php

use MarketDataApp\Client;

$client = new Client();

// Get the 10 daily candles before 2024-01-31
$candles = $client->stocks->candles(
    symbol: 'AAPL',
    to: '2024-01-31',
    countback: 10
);

echo "Retrieved " . count($candles->candles) . " candles\n";

// Get the 10 latest daily candles
$latest = $client->stocks->candles(
    symbol: 'AAPL',
    countback: 10
);
```

### Example (Multi-Year)

```php
<?php

use MarketDataApp\Client;

$client = new Client();

// Get 5 years of hourly data
// SDK automatically splits into year-long chunks and fetches concurrently
$candles = $client->stocks->candles(
    symbol: 'AAPL',
    from: '2019-01-01',
    to: '2024-01-01',
    resolution: 'H'
);

echo "Retrieved " . count($candles->candles) . " hourly candles\n";
echo "First candle: " . $candles->candles[0]->timestamp->format('Y-m-d') . "\n";
echo "Last candle: " . end($candles->candles)->timestamp->format('Y-m-d') . "\n";
```

<a name="Candle"></a>
## Candle

```php
class Candle
{
    public float $open;
    public float $high;
    public float $low;
    public float $close;
    public int $volume;
    public Carbon $timestamp;
    public ?string $symbol;
}
```

Represents a single stock candle (OHLCV data), encapsulating price and volume information for a specific time period.

### Properties

- `open` (float): The opening price.
- `high` (float): The highest price during the period.
- `low` (float): The lowest price during the period.
- `close` (float): The closing price.
- `volume` (int): The trading volume.
- `timestamp` (Carbon): The timestamp for the candle.
- `symbol` (string|null): The stock symbol (may be null for single-symbol requests).

<a name="Candles"></a>
## Candles

```php
class Candles extends ResponseBase
{
    public string $status;
    public ?int $next_time;
    public array $candles;
}
```

Represents a collection of stock candles data.

### Properties

- `status` (string): The status of the response (`"ok"` or `"no_data"`).
- `next_time` (int|null): Unix timestamp of the next available quote if no data in the requested period.
- `candles` (Candle[]): Array of Candle objects.

### Methods

- `getCsv()`: Returns the raw CSV data (when using `Format::CSV`).
- `getHtml()`: Returns the raw HTML data (when using `Format::HTML`).
- `isJson()`: Returns `true` if the response contains JSON data.
