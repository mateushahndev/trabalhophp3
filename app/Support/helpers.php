<?php

if (!function_exists('money')) {
    function money(float|int|string $value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals, ',', '.');
    }
}

if (!function_exists('br_date')) {
    function br_date(mixed $value, bool $withTime = true): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
        }
        if (is_int($value)) {
            return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $value);
        }
        $value = (string) $value;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            $date = \DateTime::createFromFormat('Y-m-d', $value);
            return $date !== false ? $date->format('d/m/Y') : $value;
        }
        foreach (['Y-m-d H:i:s', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i'] as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            if ($date !== false) {
                return $date->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
            }
        }
        $timestamp = strtotime($value);
        return $timestamp === false ? $value : date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $timestamp);
    }
}

if (!function_exists('flash')) {
    function flash(string $key): ?string
    {
        /** @var \Illuminate\Session\Store $session */
        $session = app('session');
        if (!$session->has($key)) {
            return null;
        }
        $value = (string) $session->get($key);
        $session->remove($key);
        $session->save();
        return $value;
    }
}
