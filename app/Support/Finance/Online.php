<?php

namespace Opcoes\Support\Finance;

class Online
{
    private const CACHE_KEY = 'online_probe';
    private static ?bool $state = null;

    public static function is(): bool
    {
        if (self::$state !== null) {
            return self::$state;
        }
        self::$state = self::probe();
        return self::$state;
    }

    public static function force(?bool $value): void
    {
        self::$state = $value;
    }

    private static function probe(): bool
    {
        $cached = Fetcher::getFromCache(self::CACHE_KEY);
        if (is_bool($cached)) {
            return $cached;
        }
        $timeoutMs = (int) config('finance.probe_timeout_ms', 2500);
        $hosts = (array) config('finance.probe_hosts', []);
        $online = false;
        foreach ($hosts as $host) {
            if (Fetcher::ping((string) $host, $timeoutMs)) {
                $online = true;
                break;
            }
        }
        Fetcher::saveToCache(self::CACHE_KEY, $online, (int) config('finance.probe_ttl', 300));
        return $online;
    }
}
