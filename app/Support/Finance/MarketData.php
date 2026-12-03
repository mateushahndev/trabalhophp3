<?php

namespace Opcoes\Support\Finance;

use Academe\PhpFinance\General\Utils;
use Academe\PhpFinance\Returns\TSeries;

class MarketData
{
    private const INDEX_MAP = [
        'IBOV' => '^BVSP',
        'IBOVESPA' => '^BVSP',
        'IBSP39' => '^IBSP',
    ];

    public static function yahooSymbol(string $b3): string
    {
        $b3 = strtoupper(trim($b3));
        $name = str_replace([' ', '.'], ['', '.'], $b3);
        if (isset(self::INDEX_MAP[$b3])) {
            return self::INDEX_MAP[$b3];
        }
        if (str_starts_with($name, '^')) {
            return $name;
        }
        return $name . '.SA';
    }

    public static function closes(string $b3, int $days = 365): array
    {
        if (!Online::is()) {
            return [];
        }
        $symbol = self::yahooSymbol($b3);
        $start = strtotime('-' . max(30, $days) . ' days');
        try {
            $rows = YahooChartFetcher::fetch($symbol, (int) $start);
        } catch (\Throwable) {
            $rows = [];
        }
        $result = [];
        foreach ($rows as $row) {
            if (!isset($row['Date'], $row['Close'])) {
                continue;
            }
            if ($row['Close'] === null || !is_numeric((string) $row['Close']) || (float) $row['Close'] <= 0) {
                continue;
            }
            $result[(string) $row['Date']] = (float) $row['Close'];
        }
        ksort($result);
        return $result;
    }

    public static function spot(string $b3, int $windows = 10): ?float
    {
        $closes = self::closes($b3, max(30, $windows + 5));
        if ($closes === []) {
            return null;
        }
        return (float) end($closes);
    }

    public static function returns(array $closes): array
    {
        $dates = array_keys($closes);
        $values = array_values($closes);
        $result = [];
        for ($i = 1, $n = count($values); $i < $n; $i++) {
            $previous = (float) $values[$i - 1];
            if ($previous <= 0) {
                continue;
            }
            $result[(string) $dates[$i]] = ((float) $values[$i] / $previous) - 1.0;
        }
        return $result;
    }

    public static function annualizedVolatility(array $closes): ?float
    {
        if (count($closes) < 20) {
            return null;
        }
        $rets = array_values(self::returns($closes));
        if ($rets === []) {
            return null;
        }
        return Utils::annualizedVolatility($rets, 252);
    }

    public static function stats(string $b3, int $days = 365): ?array
    {
        $closes = self::closes($b3, $days);
        if (count($closes) < 30) {
            return null;
        }
        $rets = self::returns($closes);
        $series = new TSeries(array_values($rets), array_keys($rets), 'D');
        $rfr = ReferenceRates::riskFreeRate()[0];
        $cumRet = $series->cumRet();
        $n = count($rets);
        $anlzdRet = $cumRet > -1.0 ? (((1.0 + $cumRet) ** (252 / $n)) - 1.0) * 100 : -100.0;

        return [
            'spot' => (float) end($closes),
            'last_close' => array_key_last($closes),
            'observations' => $n,
            'cumulative_return' => $cumRet,
            'annualized_return' => $anlzdRet,
            'volatility' => $series->std() * sqrt(252),
            'sharpe' => $series->sharpeRatio($rfr),
            'sortino' => $series->sortino(0.0),
            'calmar' => Utils::calmarRatio(array_values($rets), 252),
            'max_drawdown' => $series->maxDrawdown(),
            'var95' => Utils::valueAtRisk(array_values($rets), 0.95),
            'cvar95' => Utils::conditionalValueAtRisk(array_values($rets), 0.95),
        ];
    }
}
