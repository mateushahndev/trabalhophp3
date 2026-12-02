<?php

namespace Opcoes\Support\Finance;

use Academe\PhpFinance\General\Utils;
use Academe\PhpFinance\Returns\TSeries;
use Academe\PhpFinance\Statistics\OLS;
use Academe\PhpFinance\Statistics\RollingOLS;
use Illuminate\Support\Facades\DB;

class Analysis
{
    public static function realizedSales(int $userId): array
    {
        $rows = DB::select(
            <<<'SQL'
                SELECT t.data_transacao, t.preco AS preco_venda, t.quantidade,
                       p.preco_medio, c.ativo
                FROM transacoes t
                JOIN contratos  c ON c.id = t.contrato_id
                JOIN posicoes   p ON p.contrato_id = t.contrato_id
                    AND p.status = 'FECHADA' AND p.usuario_id = t.usuario_id
                WHERE t.usuario_id = :uid AND t.operacao = 'VENDA'
                ORDER BY t.data_transacao ASC, t.id ASC
            SQL,
            ['uid' => $userId],
        );

        $result = [];

        foreach ($rows as $row) {
            $precoVenda = (float) $row->preco_venda;
            $media = (float) $row->preco_medio;

            if ($media <= 0) {
                continue;
            }

            $qtd = (int) $row->quantidade;
            $pct = $precoVenda / $media - 1.0;

            $result[] = [
                'date' => (string) $row->data_transacao,
                'pnl_pct' => $pct,
                'gross' => round($pct * $qtd * $media, 2),
                'ativo' => (string) $row->ativo,
                'venda_preco' => $precoVenda,
                'media' => $media,
            ];
        }

        return $result;
    }

    public static function portfolioDailyReturns(int $userId, int $days = 252): ?array
    {
        if (!Online::is()) {
            return null;
        }

        $ativos = DB::select(
            <<<'SQL'
                SELECT c.ativo
                FROM posicoes p JOIN contratos c ON c.id = p.contrato_id
                WHERE p.usuario_id = :uid AND p.status = 'ABERTA' AND p.quantidade_aberta > 0
                ORDER BY p.quantidade_aberta DESC
            SQL,
            ['uid' => $userId],
        );

        if ($ativos === []) {
            return null;
        }

        $closes = MarketData::closes((string) $ativos[0]->ativo, $days);
        $returns = MarketData::returns($closes);

        return $returns !== [] ? $returns : null;
    }

    public static function tradeMetrics(int $userId): ?array
    {
        $sales = self::realizedSales($userId);

        if (count($sales) < 2) {
            return null;
        }

        $returns = array_map(static fn (array $s): float => $s['pnl_pct'], $sales);
        $series = new TSeries(array_values($returns), array_keys($returns), 'D');
        $rfr = ReferenceRates::riskFreeRate()[0];

        $total = round(array_sum(array_map(static fn (array $s): float => $s['gross'], $sales)), 2);
        $wins = count(array_filter($sales, static fn (array $s): bool => $s['pnl_pct'] > 0));
        $losses = count($sales) - $wins;
        $winRate = $wins / count($sales);

        $winGrosses = array_map(
            static fn (array $s): float => $s['gross'],
            array_filter($sales, static fn (array $s): bool => $s['gross'] > 0),
        );
        $lossGrosses = array_map(
            static fn (array $s): float => abs((float) $s['gross']),
            array_filter($sales, static fn (array $s): bool => $s['gross'] <= 0),
        );

        $avgWin = $wins > 0 && $winGrosses !== [] ? array_sum($winGrosses) / $wins : 0.01;
        $avgLoss = $losses > 0 && $lossGrosses !== [] ? array_sum($lossGrosses) / $losses : 0.01;

        $kelly = $winRate < 1.0 && $avgLoss > 0
            ? Utils::kellyFormula($winRate, max($avgWin, 0.01), max($avgLoss, 0.01))
            : null;
        $kellyPct = $kelly !== null ? round($kelly * 100, 1) : null;

        return [
            'count' => count($sales),
            'total_pnl' => $total,
            'wins' => $wins,
            'losses' => $losses,
            'win_rate' => round($winRate * 100, 1),
            'avg_win_pct' => round($avgWin * 100, 2),
            'avg_loss_pct' => round($avgLoss * 100, 2),
            'sharpe' => round($series->sharpeRatio($rfr), 3),
            'sortino' => round($series->sortino(0.0), 3),
            'calmar' => round(Utils::calmarRatio($returns, 252), 3),
            'max_drawdown' => round($series->maxDrawdown() * 100, 2),
            'var95' => round(Utils::valueAtRisk($returns, 0.95) * 100, 2),
            'cvar95' => round(Utils::conditionalValueAtRisk($returns, 0.95) * 100, 2),
            'kelly' => $kellyPct,
            'kelly_note' => $kellyPct !== null
                ? ($kellyPct > 0
                    ? sprintf('Kelly sugere apostar %s%% do capital', $kellyPct)
                    : 'Kelly negativo — evite alavancagem')
                : 'Dados insuficientes (>= 2 trades necessários)',
        ];
    }

    public static function benchmark(int $userId, int $days = 252): ?array
    {
        $returns = self::portfolioDailyReturns($userId, $days);

        if ($returns === null || count($returns) < 30) {
            return null;
        }

        $benchCloses = MarketData::closes((string) config('finance.benchmark_b3', 'IBOV'), $days);

        if ($benchCloses === [] || count($benchCloses) < 30) {
            return null;
        }

        $benchRet = MarketData::returns($benchCloses);
        $intersect = [];

        foreach ($returns as $d => $r) {
            if (isset($benchRet[$d])) {
                $intersect[$d] = [$r, $benchRet[$d]];
            }
        }

        if (count($intersect) < 30) {
            return null;
        }

        $y = array_column($intersect, 0);
        $X = array_column($intersect, 1);

        try {
            $ols = new OLS($y, $X, true);
        } catch (\InvalidArgumentException) {
            return null;
        }

        $cfs = $ols->getCoefficients();

        return [
            'beta' => round((float) ($cfs[1] ?? 0), 3),
            'alpha' => round(((float) ($cfs[0] ?? 0)) * 252, 5),
            'r_squared' => round($ols->getRSquared(), 4),
            'p_value' => round((float) ($ols->getPValues()[1] ?? 1.0), 4),
            'n' => count($y),
        ];
    }

    public static function rollingBeta(int $userId, int $days = 252, int $window = 21): ?array
    {
        $returns = self::portfolioDailyReturns($userId, $days);

        if ($returns === null || count($returns) < $window + 10) {
            return null;
        }

        $benchCloses = MarketData::closes((string) config('finance.benchmark_b3', 'IBOV'), $days);

        if ($benchCloses === [] || count($benchCloses) < $window + 10) {
            return null;
        }

        $benchRet = MarketData::returns($benchCloses);
        $intersect = [];

        foreach ($returns as $d => $r) {
            if (isset($benchRet[$d])) {
                $intersect[$d] = [$r, $benchRet[$d]];
            }
        }

        if (count($intersect) < $window + 2) {
            return null;
        }

        $y = array_column($intersect, 0);
        $X = array_map(static fn (array $v): array => [$v[1]], array_values($intersect));

        try {
            $rolling = new RollingOLS($y, $X, $window, true);
        } catch (\InvalidArgumentException) {
            return null;
        }

        $betaSeries = $rolling->getCoefficientSeries(1);
        $rSquared = $rolling->getRSquared();
        $count = count($betaSeries);

        if ($count === 0) {
            return null;
        }

        $firstBeta = (float) ($betaSeries[0] ?? 0);
        $lastBeta = (float) (is_int(array_key_last($betaSeries)) ? end($betaSeries) : 0);
        $avgBeta = array_sum($betaSeries) / $count;

        if ($count > 1) {
            $sumSq = array_reduce(
                $betaSeries,
                static fn (float $carry, float $b): float => $carry + ($b - $avgBeta) ** 2,
                0.0,
            );
            $stdBeta = sqrt($sumSq / ($count - 1));
        } else {
            $stdBeta = 0.0;
        }

        $avgRs = $rSquared !== [] ? array_sum($rSquared) / count($rSquared) : 0;

        return [
            'first_beta' => round($firstBeta, 3),
            'last_beta' => round($lastBeta, 3),
            'avg_beta' => round($avgBeta, 3),
            'std_beta' => round($stdBeta, 3),
            'avg_r_squared' => round($avgRs, 4),
            'windows' => $count,
            'window_size' => $window,
        ];
    }

    public static function factorModel5F(int $userId, int $days = 126): ?array
    {
        if (!class_exists(\ZipArchive::class)) {
            return ['zip_unavailable' => true, 'zip_note' => 'ext-zip ausente — Fama-French diário indisponível'];
        }

        $returns = self::portfolioDailyReturns($userId, $days);

        if ($returns === null) {
            return [
                'returns_unavailable' => true,
                'returns_note' => 'sem retornos de carteira (posições abertas insuficientes)',
            ];
        }

        try {
            $ff = Fetcher::fetcher()->getFamaFrench('F-F_Research_Data_5_Factors_2x3_daily');
        } catch (\Throwable $e) {
            return ['ff_info' => $e->getMessage()];
        }

        if ($ff === []) {
            return ['ff_empty' => true, 'ff_note' => 'dados Fama-French retornados vazios'];
        }

        $ffDates = [];
        $ffValues = [];

        foreach ($ff as $row) {
            $dateStr = (string) ($row['date'] ?? '');

            if ($dateStr === '') {
                continue;
            }

            $values = $row['values'] ?? [];

            if (!is_array($values) || count($values) < 5) {
                continue;
            }

            preg_match('/(\d{4})(\d{2})(\d{2})/', $dateStr, $m);
            $dateStr = ($m[1] ?? '') . '-' . ($m[2] ?? '') . '-' . ($m[3] ?? '');

            $v = [];

            foreach (array_slice($values, 0, 5) as $val) {
                $num = (float) $val;

                if (!\is_finite($num)) {
                    continue 2;
                }

                $v[] = $num / 100.0;
            }

            if (count($v) < 5) {
                continue;
            }

            $ffDates[] = $dateStr;
            $ffValues[] = $v;
        }

        if ($ffValues === [] || count($ffValues) < min(30, intdiv($days, 30))) {
            return [
                'ff_rows_insufficient' => count($ffValues),
                'ff_note' => 'linhas Fama-French insuficientes para regressão',
            ];
        }

        $intersect = [];

        foreach ($ffValues as $i => $frow) {
            $d = (string) ($ffDates[$i] ?? '');

            if (isset($returns[$d])) {
                $intersect[$d] = [$returns[$d], $frow];
            }
        }

        if (count($intersect) < 30) {
            return [
                'aligned_count' => count($intersect),
                'ff_note' => 'poucas datas alinhadas (mín. 30) para regressão',
            ];
        }

        $y = [];
        $X = [];

        foreach ($intersect as $pair) {
            $y[] = $pair[0];
            $X[] = $pair[1];
        }

        $n = count($y);

        try {
            $ols = new OLS($y, $X, true);
        } catch (\InvalidArgumentException $e) {
            return ['ols_error' => $e->getMessage(), 'n' => $n];
        } catch (\Throwable $ex) {
            return ['ols_error' => $ex->getMessage(), 'n' => $n];
        }

        $cfs = $ols->getCoefficients();
        $labels = array_slice(['alpha (intercept)', 'Mkt-RF', 'SMB', 'HML', 'RMW', 'CMA'], 0, count($cfs));
        $pvals = array_slice($ols->getPValues(), 0, count($cfs));

        return [
            'n' => $n,
            'r_squared' => round($ols->getRSquared(), 4),
            'adj_r_squared' => round($ols->getAdjustedRSquared() ?? 0, 4),
            'loadings' => array_combine($labels, array_map(static fn ($c): float => round((float) $c, 5), array_values($cfs))),
            'p_values' => array_combine($labels, array_map(static fn ($p): float => round((float) $p, 4), array_values($pvals))),
            'ff_note' => null,
        ];
    }
}
