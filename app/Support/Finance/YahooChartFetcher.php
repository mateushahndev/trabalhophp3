<?php

namespace Opcoes\Support\Finance;

use GuzzleHttp\RequestOptions;

class YahooChartFetcher
{
    private const ENDPOINT = 'https://query1.finance.yahoo.com/v8/finance/chart/';

    public static function fetch(string $symbol, int $startTimestamp): array
    {
        $cacheKey = 'yahoo_' . md5($symbol);
        $cached = Fetcher::getFromCache($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }
        try {
            $url = self::ENDPOINT . rawurlencode($symbol)
                . '?period1=' . $startTimestamp
                . '&period2=' . time()
                . '&interval=1d';

            $response = Fetcher::client()->get($url, [
                RequestOptions::HEADERS => [
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'Accept' => 'application/json',
                ],
            ]);
            $payload = json_decode((string) $response->getBody(), true);
            $rows = self::parse(is_array($payload) ? $payload : []);
            Fetcher::saveToCache($cacheKey, $rows, (int) config('finance.chart_ttl', 3600));
            return $rows;
        } catch (\Throwable) {
            return [];
        }
    }

    private static function parse(array $payload): array
    {
        $result = $payload['chart']['result'][0] ?? null;
        if (!is_array($result)) {
            return [];
        }
        $timestamps = is_array($result['timestamp'] ?? null) ? $result['timestamp'] : [];
        if ($timestamps === []) {
            return [];
        }
        $indicators = is_array($result['indicators'] ?? null) ? $result['indicators'] : [];
        $quote = $indicators['quote'][0] ?? [];
        $adjclose = $indicators['adjclose'][0]['adjclose'] ?? null;
        $rows = [];
        foreach ($timestamps as $i => $ts) {
            $close = $quote['close'][$i] ?? null;
            if ($close === null || !is_numeric((string) $close)) {
                continue;
            }
            $open = $quote['open'][$i] ?? null;
            $high = $quote['high'][$i] ?? null;
            $low = $quote['low'][$i] ?? null;
            $volume = $quote['volume'][$i] ?? null;
            $adj = is_array($adjclose) ? ($adjclose[$i] ?? null) : ($adjclose ?? (float) $close);
            $rows[] = [
                'Date' => date('Y-m-d', (int) $ts),
                'Open' => is_numeric((string) $open) ? (float) $open : null,
                'High' => is_numeric((string) $high) ? (float) $high : null,
                'Low' => is_numeric((string) $low) ? (float) $low : null,
                'Close' => (float) $close,
                'Adj Close' => is_numeric((string) $adj) ? (float) $adj : (float) $close,
                'Volume' => is_numeric((string) $volume) ? (int) $volume : null,
            ];
        }
        return $rows;
    }
}
