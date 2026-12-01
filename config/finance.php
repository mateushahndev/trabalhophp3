<?php

return [
    'cache_dir' => env('FINANCE_CACHE_DIR', storage_path('finance/cache')),
    'probe_ttl' => 300,
    'chart_ttl' => 86400,
    'risk_free_fallback' => 0.1375,
    'history_days' => 365,
    'chart_days' => 365,
    'probe_timeout_ms' => 30000,
    'probe_hosts' => [
        'https://query1.finance.yahoo.com/',
        'http://mba.tuck.dartmouth.edu/',
    ],
    'fred_api_key' => env('FINANCE_FRED_API_KEY'),
    'benchmark_b3' => 'IBOV',
];
