<?php

namespace MarketDataApp\Tests\Integration\Stocks;

use Carbon\Carbon;
use GuzzleHttp\Exception\GuzzleException;
use MarketDataApp\Endpoints\Requests\Parameters;
use MarketDataApp\Endpoints\Responses\Stocks\Candle;
use MarketDataApp\Endpoints\Responses\Stocks\Candles;
use MarketDataApp\Enums\DateFormat;
use MarketDataApp\Enums\Format;
use MarketDataApp\Exceptions\ApiException;

/**
 * Integration tests for the Stocks Candles endpoint.
 */
class CandlesTest extends StocksTestCase
{
    /**
     * Test successful retrieval of stock candles.
     *
     * @throws GuzzleException|ApiException
     */
    #[\PHPUnit\Framework\Attributes\Group('ci')]
    public function testCandles_success()
    {
        $response = $this->client->stocks->candles(
            symbol: "AAPL",
            from: '2022-09-01',
            to: '2022-09-05',
            resolution: 'D'
        );

        $this->assertInstanceOf(Candles::class, $response);
        $this->assertSame('ok', $response->status);
        $this->assertNotEmpty($response->candles);

        $this->assertInstanceOf(Candle::class, $response->candles[0]);
        $this->assertSame('AAPL', $response->candles[0]->symbol);
        $this->assertGreaterThanOrEqual('2022-09-01', $response->candles[0]->timestamp->toDateString());
        $this->assertLessThanOrEqual('2022-09-05', $response->candles[array_key_last($response->candles)]->timestamp->toDateString());
        $this->assertEquals('double', gettype($response->candles[0]->close));
        $this->assertEquals('double', gettype($response->candles[0]->high));
        $this->assertEquals('double', gettype($response->candles[0]->low));
        $this->assertEquals('double', gettype($response->candles[0]->open));
        $this->assertEquals('integer', gettype($response->candles[0]->volume));
        $this->assertInstanceOf(Carbon::class, $response->candles[0]->timestamp);
    }

    /**
     * Test successful retrieval of stock candles in CSV format.
     */
    public function testCandles_csv_success()
    {
        $response = $this->client->stocks->candles(
            symbol: "AAPL",
            from: '2022-09-01',
            to: '2022-09-05',
            resolution: 'D',
            parameters: new Parameters(format: Format::CSV)
        );

        $this->assertInstanceOf(Candles::class, $response);
        $this->assertEquals('string', gettype($response->getCsv()));
    }

    /**
     * Test stocks candles with human-readable format.
     * Verifies that the API returns human-readable JSON keys with spaces.
     */
    public function testCandles_humanReadable_returnsHumanReadableKeys()
    {
        $response = $this->client->stocks->candles(
            symbol: "AAPL",
            from: '2024-01-01',
            to: '2024-01-05',
            resolution: 'D',
            parameters: new Parameters(use_human_readable: true)
        );

        $this->assertInstanceOf(Candles::class, $response);
        $this->assertEquals('ok', $response->status);
        $this->assertNotEmpty($response->candles);
        $this->assertInstanceOf(Candle::class, $response->candles[0]);
        $this->assertEquals('double', gettype($response->candles[0]->open));
        $this->assertEquals('double', gettype($response->candles[0]->high));
        $this->assertEquals('double', gettype($response->candles[0]->low));
        $this->assertEquals('double', gettype($response->candles[0]->close));
        $this->assertEquals('integer', gettype($response->candles[0]->volume));
        $this->assertInstanceOf(Carbon::class, $response->candles[0]->timestamp);
    }

    /**
     * Test candles endpoint with CSV format and dateformat=unix.
     * Verifies that the CSV response contains Unix timestamps.
     *
     * @throws GuzzleException|ApiException
     */
    public function testCandles_csv_dateFormat_unix_returnsCsv(): void
    {
        $response = $this->client->stocks->candles(
            symbol: "AAPL",
            from: '2023-01-01',
            to: '2023-01-05',
            resolution: 'D',
            parameters: new Parameters(format: Format::CSV, date_format: DateFormat::UNIX)
        );

        $this->assertInstanceOf(Candles::class, $response);
        $this->assertTrue($response->isCsv());

        $csv = $response->getCsv();
        $this->assertNotEmpty($csv);

        // Parse CSV and verify date column contains numeric values (Unix timestamps)
        $lines = explode("\n", trim($csv));
        if (count($lines) > 1) {
            // Get header row to find date column index
            $headerRow = str_getcsv($lines[0], ',', '"', '\\');
            $dateColumnIndex = array_search('t', $headerRow);
            if ($dateColumnIndex === false) {
                $dateColumnIndex = array_search('Date', $headerRow);
            }

            if ($dateColumnIndex !== false && count($lines) > 1) {
                // Check first data row
                $dataRow = str_getcsv($lines[1], ',', '"', '\\');
                if (isset($dataRow[$dateColumnIndex])) {
                    $dateValue = $dataRow[$dateColumnIndex];
                    // Unix timestamps are numeric
                    $this->assertTrue(is_numeric($dateValue), "Date value should be numeric (Unix timestamp), got: $dateValue");
                    $this->assertGreaterThan(1000000000, (int)$dateValue, "Unix timestamp should be > 1000000000, got: $dateValue");
                }
            }
        }
    }

    /**
     * Test candles endpoint with CSV format and dateformat=timestamp.
     * Verifies that the CSV response contains ISO timestamp strings.
     *
     * @throws GuzzleException|ApiException
     */
    public function testCandles_csv_dateFormat_timestamp_returnsCsv(): void
    {
        $response = $this->client->stocks->candles(
            symbol: "AAPL",
            from: '2023-01-01',
            to: '2023-01-05',
            resolution: 'D',
            parameters: new Parameters(format: Format::CSV, date_format: DateFormat::TIMESTAMP)
        );

        $this->assertInstanceOf(Candles::class, $response);
        $this->assertTrue($response->isCsv());

        $csv = $response->getCsv();
        $this->assertNotEmpty($csv);

        // Parse CSV and verify date column contains ISO timestamp strings
        $lines = explode("\n", trim($csv));
        if (count($lines) > 1) {
            // Get header row to find date column index
            $headerRow = str_getcsv($lines[0], ',', '"', '\\');
            $dateColumnIndex = array_search('t', $headerRow);
            if ($dateColumnIndex === false) {
                $dateColumnIndex = array_search('Date', $headerRow);
            }

            if ($dateColumnIndex !== false && count($lines) > 1) {
                // Check first data row
                $dataRow = str_getcsv($lines[1], ',', '"', '\\');
                if (isset($dataRow[$dateColumnIndex])) {
                    $dateValue = $dataRow[$dateColumnIndex];
                    // ISO timestamps contain 'T' or '-' and are not purely numeric
                    $this->assertFalse(is_numeric($dateValue), "Date value should be ISO string, got: $dateValue");
                    // Check for ISO format pattern (contains T or -)
                    $this->assertTrue(
                        strpos($dateValue, 'T') !== false || strpos($dateValue, '-') !== false,
                        "Date value should be ISO format, got: $dateValue"
                    );
                }
            }
        }
    }

    /**
     * Test candles endpoint with CSV format and dateformat=spreadsheet.
     * Verifies that the CSV response contains spreadsheet date numbers.
     *
     * @throws GuzzleException|ApiException
     */
    public function testCandles_csv_dateFormat_spreadsheet_returnsCsv(): void
    {
        $response = $this->client->stocks->candles(
            symbol: "AAPL",
            from: '2023-01-01',
            to: '2023-01-05',
            resolution: 'D',
            parameters: new Parameters(format: Format::CSV, date_format: DateFormat::SPREADSHEET)
        );

        $this->assertInstanceOf(Candles::class, $response);
        $this->assertTrue($response->isCsv());

        $csv = $response->getCsv();
        $this->assertNotEmpty($csv);

        // Parse CSV and verify date column contains numeric values (spreadsheet dates are smaller than Unix)
        $lines = explode("\n", trim($csv));
        if (count($lines) > 1) {
            // Get header row to find date column index
            $headerRow = str_getcsv($lines[0], ',', '"', '\\');
            $dateColumnIndex = array_search('t', $headerRow);
            if ($dateColumnIndex === false) {
                $dateColumnIndex = array_search('Date', $headerRow);
            }

            if ($dateColumnIndex !== false && count($lines) > 1) {
                // Check first data row
                $dataRow = str_getcsv($lines[1], ',', '"', '\\');
                if (isset($dataRow[$dateColumnIndex])) {
                    $dateValue = $dataRow[$dateColumnIndex];
                    // Spreadsheet dates are numeric but smaller than Unix timestamps
                    $this->assertTrue(is_numeric($dateValue), "Date value should be numeric (spreadsheet date), got: $dateValue");
                    // Spreadsheet dates are typically < 1000000 (days since 1900)
                    $numericValue = (float)$dateValue;
                    $this->assertLessThan(1000000, $numericValue, "Spreadsheet date should be < 1000000, got: $dateValue");
                }
            }
        }
    }

    /**
     * Countback with to and no from returns the candles before to (#125).
     */
    #[\PHPUnit\Framework\Attributes\Group('ci')]
    public function testCandles_toAndCountback_returnsTheCandlesBeforeTo(): void
    {
        $response = $this->client->stocks->candles('AAPL', to: '2024-01-31', countback: 3);

        $this->assertSame('ok', $response->status);
        $this->assertSame(
            ['2024-01-26', '2024-01-29', '2024-01-30'],
            array_map(
                fn ($candle) => $candle->timestamp->copy()->setTimezone('America/New_York')->toDateString(),
                $response->candles
            )
        );
    }

    /**
     * premarket=true returns candles from the pre-market session (04:00-09:30 ET), which the
     * unfiltered (default) request for the same window cannot, since the default only includes
     * the regular session.
     */
    #[\PHPUnit\Framework\Attributes\Group('ci')]
    public function testCandles_premarketTrue_includesPreMarketSession(): void
    {
        $unfiltered = $this->client->stocks->candles(
            'AAPL',
            from: '2024-01-02T04:00:00-05:00',
            to: '2024-01-02T09:29:00-05:00',
            resolution: '1'
        );
        $this->assertEmpty($unfiltered->candles);

        $response = $this->client->stocks->candles(
            'AAPL',
            from: '2024-01-02T04:00:00-05:00',
            to: '2024-01-02T09:29:00-05:00',
            resolution: '1',
            premarket: true
        );

        $this->assertSame('ok', $response->status);
        $this->assertNotEmpty($response->candles);
        foreach ($response->candles as $candle) {
            $time = $candle->timestamp->copy()->setTimezone('America/New_York');
            $this->assertSame('2024-01-02', $time->toDateString());
            $this->assertTrue(
                $time->toTimeString() >= '04:00:00' && $time->toTimeString() < '09:30:00',
                "Candle at {$time->toTimeString()} is outside the pre-market session"
            );
        }
    }

    /**
     * regular=false excludes the regular session (09:30-16:00 ET), which the unfiltered (default)
     * request for the same window cannot, since the default includes the regular session.
     */
    #[\PHPUnit\Framework\Attributes\Group('ci')]
    public function testCandles_regularFalse_excludesRegularSession(): void
    {
        // The API rejects a request with no session selected at all ("No session selected. Set
        // at least one of premarket, regular, postmarket or overnight to true."), so postmarket
        // is set to true here to keep one session active while regular is excluded. The window
        // spans the regular session's 16:00 ET close: the unfiltered (default) answer for it
        // contains candles before 16:00 (the regular session), which the filtered answer must
        // not, and an empty answer cannot satisfy either.
        $unfiltered = $this->client->stocks->candles(
            'AAPL',
            from: '2024-01-02T15:55:00-05:00',
            to: '2024-01-02T16:30:00-05:00',
            resolution: '1'
        );
        $this->assertSame('ok', $unfiltered->status);
        $this->assertNotEmpty($unfiltered->candles);

        $response = $this->client->stocks->candles(
            'AAPL',
            from: '2024-01-02T15:55:00-05:00',
            to: '2024-01-02T16:30:00-05:00',
            resolution: '1',
            regular: false,
            postmarket: true
        );

        $this->assertSame('ok', $response->status);
        $this->assertNotEmpty($response->candles);
        foreach ($response->candles as $candle) {
            $time = $candle->timestamp->copy()->setTimezone('America/New_York');
            $this->assertTrue(
                $time->toTimeString() >= '16:00:00',
                "Candle at {$time->toTimeString()} is before the regular session's close and should have been excluded"
            );
        }
    }

    /**
     * postmarket=true returns candles from the post-market session (16:00-20:00 ET), which the
     * unfiltered (default) request for the same window cannot, since the default only includes
     * the regular session.
     */
    #[\PHPUnit\Framework\Attributes\Group('ci')]
    public function testCandles_postmarketTrue_includesPostMarketSession(): void
    {
        $unfiltered = $this->client->stocks->candles(
            'AAPL',
            from: '2024-01-02T16:01:00-05:00',
            to: '2024-01-02T16:30:00-05:00',
            resolution: '1'
        );
        $this->assertEmpty($unfiltered->candles);

        $response = $this->client->stocks->candles(
            'AAPL',
            from: '2024-01-02T16:01:00-05:00',
            to: '2024-01-02T16:30:00-05:00',
            resolution: '1',
            postmarket: true
        );

        $this->assertSame('ok', $response->status);
        $this->assertNotEmpty($response->candles);
        foreach ($response->candles as $candle) {
            $time = $candle->timestamp->copy()->setTimezone('America/New_York');
            $this->assertSame('2024-01-02', $time->toDateString());
            $this->assertTrue(
                $time->toTimeString() >= '16:00:00' && $time->toTimeString() < '20:00:00',
                "Candle at {$time->toTimeString()} is outside the post-market session"
            );
        }
    }

    /**
     * overnight=true returns candles from the overnight session (21:00-04:00 ET), which the
     * unfiltered (default) request for the same window cannot, since none of the other sessions
     * cover it.
     */
    #[\PHPUnit\Framework\Attributes\Group('ci')]
    public function testCandles_overnightTrue_includesOvernightSession(): void
    {
        // 2026-12-07 (Monday): overnight trading for equities is a comparatively recent addition,
        // so a date from early 2024 has no overnight candles even with overnight=true. Use a
        // recent trading date instead, consistent with the date-only boundary test below.
        $unfiltered = $this->client->stocks->candles(
            'AAPL',
            from: '2026-12-07T21:00:00-05:00',
            to: '2026-12-07T23:59:00-05:00',
            resolution: '1'
        );
        $this->assertEmpty($unfiltered->candles);

        $response = $this->client->stocks->candles(
            'AAPL',
            from: '2026-12-07T21:00:00-05:00',
            to: '2026-12-07T23:59:00-05:00',
            resolution: '1',
            overnight: true
        );

        $this->assertSame('ok', $response->status);
        $this->assertNotEmpty($response->candles);
        foreach ($response->candles as $candle) {
            $time = $candle->timestamp->copy()->setTimezone('America/New_York');
            $this->assertSame('2026-12-07', $time->toDateString());
            $this->assertTrue(
                $time->toTimeString() >= '21:00:00',
                "Candle at {$time->toTimeString()} is outside the overnight session"
            );
        }
    }

    /**
     * With overnight=true, a date-only `from`/`to` selects the trading date, whose overnight
     * session starts at 21:00 ET on the calendar day before (2026-12-07 is a Monday, so its
     * overnight session starts Sunday 2026-12-06 at 21:00 ET). The unfiltered (default) request
     * for the same trading date cannot include candles dated the day before, since it has no
     * overnight session.
     */
    #[\PHPUnit\Framework\Attributes\Group('ci')]
    public function testCandles_overnightTrue_dateOnlyFromIncludesPriorEveningSession(): void
    {
        $unfiltered = $this->client->stocks->candles(
            'AAPL',
            from: '2026-12-07',
            to: '2026-12-07',
            resolution: '1'
        );
        foreach ($unfiltered->candles as $candle) {
            $this->assertSame(
                '2026-12-07',
                $candle->timestamp->copy()->setTimezone('America/New_York')->toDateString()
            );
        }

        $response = $this->client->stocks->candles(
            'AAPL',
            from: '2026-12-07',
            to: '2026-12-07',
            resolution: '1',
            overnight: true
        );

        $this->assertSame('ok', $response->status);
        $this->assertNotEmpty($response->candles);
        $dates = array_map(
            fn ($candle) => $candle->timestamp->copy()->setTimezone('America/New_York')->toDateString(),
            $response->candles
        );
        $this->assertContains('2026-12-06', $dates);
    }
}
