<?php

namespace Opcoes\Support\Finance;

use Academe\PhpFinance\Datasets\DataFetcher;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\RequestOptions;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

class Fetcher
{
    private static ?CacheItemPoolInterface $cache = null;
    private static ?DataFetcher $fetcher = null;
    private static ?Client $client = null;

    public static function cache(): CacheItemPoolInterface
    {
        if (self::$cache === null) {
            $dir = (string) config('finance.cache_dir', sys_get_temp_dir() . '/opcoes_b3_cache');
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            self::$cache = new FilesystemAdapter('opcoes_b3', 14400, $dir);
        }
        return self::$cache;
    }

    public static function client(): Client
    {
        if (self::$client === null) {
            self::$client = new Client([
                RequestOptions::TIMEOUT => 10,
                RequestOptions::CONNECT_TIMEOUT => 5,
            ]);
        }
        return self::$client;
    }

    public static function fetcher(): DataFetcher
    {
        if (self::$fetcher === null) {
            self::$fetcher = new DataFetcher(
                httpClient: self::client(),
                requestFactory: new HttpFactory(),
                cache: self::cache(),
            );
        }
        return self::$fetcher;
    }

    public static function getFromCache(string $key): mixed
    {
        try {
            $item = self::cache()->getItem($key);
            return $item->isHit() ? $item->get() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function saveToCache(string $key, mixed $data, int $ttl = 86400): void
    {
        try {
            $item = self::cache()->getItem($key);
            $item->set($data)->expiresAfter($ttl);
            self::cache()->save($item);
        } catch (\Throwable) {
            // cache best-effort
        }
    }

    public static function ping(string $url, int $timeoutMs): bool
    {
        try {
            self::client()->get($url, [
                RequestOptions::CONNECT_TIMEOUT => max(1, intdiv($timeoutMs, 1000)),
                RequestOptions::TIMEOUT => max(2, intdiv($timeoutMs, 1000)),
                RequestOptions::HTTP_ERRORS => false,
            ]);
            return true;
        } catch (ConnectException) {
            return false;
        } catch (\Throwable) {
            return false;
        }
    }
}
