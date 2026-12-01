<?php

namespace Opcoes\Support\Finance;

class ReferenceRates
{
    private static ?array $cached = null;

    public static function riskFreeRate(): array
    {
        if (self::$cached !== null) {
            return self::$cached;
        }
        $default = (float) config('finance.risk_free_fallback', 0.14);
        if (!Online::is()) {
            return self::$cached = [$default, 'sem conexão (padrão)'];
        }
        $apiKey = config('finance.fred_api_key') ?: (getenv('FRED_API_KEY') ?: null);
        if (is_string($apiKey) && $apiKey !== '') {
            try {
                $obs = Fetcher::fetcher()->getFRED(
                    'DGS10',
                    date('Y-m-d', strtotime('-3 years')),
                    null,
                    $apiKey,
                );
                if ($obs !== []) {
                    $last = end($obs);
                    if (isset($last['value']) && is_numeric((string) $last['value'])) {
                        return self::$cached = [(float) $last['value'] / 100.0, 'FRED DGS10'];
                    }
                }
            } catch (\Throwable) {
                // fallback
            }
        }
        return self::$cached = [$default, '(config padrão)'];
    }
}
