<?php

namespace Opcoes\Support\Finance;

use Academe\PhpFinance\Options\BlackScholes;
use DateTimeImmutable;

class Options
{
    public static function analyze(array $contract, float $spot, float $vol, float $rfr): ?array
    {
        $bs = self::build($contract, $spot, $vol, $rfr);

        if ($bs === null) {
            return null;
        }

        $type = self::type($contract);

        return [
            'type' => $type,
            'spot' => $spot,
            'strike' => (float) ($contract['preco_exercicio'] ?? 0),
            'expiry_date' => (string) ($contract['data_vencto'] ?? ''),
            'time_to_expiry' => self::expiryFraction((string) ($contract['data_vencto'] ?? '')),
            'risk_free_rate' => $rfr,
            'volatility' => $vol,
            'theoretical_price' => $type === 'call' ? $bs->callPrice() : $bs->putPrice(),
            'greeks' => $bs->getGreeks($type),
            'implied_vol' => self::impliedVol($contract, $spot, $vol, $rfr),
        ];
    }

    public static function build(array $contract, float $spot, float $vol, float $rfr): ?BlackScholes
    {
        $t = self::expiryFraction((string) ($contract['data_vencto'] ?? ''));
        $k = (float) ($contract['preco_exercicio'] ?? 0);

        if ($spot <= 0 || $k <= 0 || $t < 0) {
            return null;
        }

        try {
            return new BlackScholes(
                spotPrice: $spot,
                strikePrice: $k,
                timeToExpiry: $t,
                riskFreeRate: $rfr,
                volatility: $vol,
            );
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    public static function expiration(string $dateStr): float
    {
        $now = new DateTimeImmutable('today');
        $exp = DateTimeImmutable::createFromFormat('Y-m-d', $dateStr);

        if ($exp === false) {
            return 0.0;
        }

        $diff = $now->diff($exp);

        return $diff->invert ? 0.0 : (float) $diff->days / 365.25;
    }

    public static function expiryFraction(string $dateStr): float
    {
        return self::expiration($dateStr);
    }

    public static function impliedVol(array $contract, float $spot, float $vol, float $rfr): ?float
    {
        $market = (float) ($contract['preco_atual'] ?? 0);

        if ($market <= 0) {
            return null;
        }

        $model = self::build($contract, $spot, $vol, $rfr);

        if ($model === null) {
            return null;
        }

        $type = self::type($contract);
        $intrinsic = $type === 'call'
            ? max(0.0, $spot - (float) $contract['preco_exercicio'])
            : max(0.0, (float) $contract['preco_exercicio'] - $spot);

        if ($market < $intrinsic * 0.99) {
            return null;
        }

        try {
            $iv = $model->impliedVolatility($market, $type, 1e-8, 100);
        } catch (\Throwable) {
            return null;
        }

        if ($iv === null || $iv < 0.01 || $iv > 4.0) {
            return null;
        }

        try {
            $t = self::expiryFraction((string) ($contract['data_vencto'] ?? ''));
            $check = new BlackScholes($spot, (float) $contract['preco_exercicio'], $t, $rfr, $iv);
            $price = $type === 'call' ? $check->callPrice() : $check->putPrice();

            if (abs($price - $market) > max(0.01, 0.025 * $market)) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }

        return $iv;
    }

    public static function portfolioGreeks(iterable $positions, ?callable $marketProvider): array
    {
        $totals = ['delta' => 0.0, 'gamma' => 0.0, 'vega' => 0.0, 'theta' => 0.0];
        $details = [];
        $incomplete = 0;
        $qtdTotal = 0;

        foreach ($positions as $p) {
            $qtd = (int) ($p['quantidade_aberta'] ?? 0);

            if ($qtd <= 0) {
                continue;
            }

            $qtdTotal += $qtd;
            $market = $marketProvider !== null ? $marketProvider((string) ($p['ativo'] ?? '')) : null;

            if ($market === null) {
                $incomplete++;
                continue;
            }

            $bs = self::build($p, (float) $market['spot'], (float) $market['vol'], (float) $market['rfr']);

            if ($bs === null) {
                $incomplete++;
                continue;
            }

            $g = $bs->getGreeks(self::type($p));

            $totals['delta'] += $g['delta'] * $qtd;
            $totals['gamma'] += $g['gamma'] * $qtd;
            $totals['vega'] += $g['vega'] * $qtd;
            $totals['theta'] += $g['theta'] * $qtd;

            $details[] = [
                'ativo' => (string) ($p['ativo'] ?? ''),
                'tipo_opcao' => strtoupper((string) ($p['tipo_opcao'] ?? '')),
                'qtd' => $qtd,
                'spot' => round((float) $market['spot'], 2),
                'vol' => round($market['vol'] * 100, 2) . '%',
                'delta' => round($g['delta'] * $qtd, 2),
                'gamma' => round($g['gamma'] * $qtd, 4),
                'vega' => round($g['vega'] * $qtd, 2),
                'theta' => round($g['theta'] * $qtd, 2),
            ];
        }

        return [
            'delta' => round($totals['delta'], 2),
            'gamma' => round($totals['gamma'], 4),
            'vega' => round($totals['vega'], 2),
            'theta' => round($totals['theta'], 2),
            'details' => $details,
            'incomplete' => $incomplete,
            'has_value' => $details !== [],
            'total_qtd' => $qtdTotal,
        ];
    }

    private static function type(array $contract): string
    {
        return strtolower((string) ($contract['tipo_opcao'] ?? '')) === 'put' ? 'put' : 'call';
    }
}
