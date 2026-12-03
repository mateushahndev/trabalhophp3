<?php

declare(strict_types=1);

namespace Opcoes\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Opcoes\Models\Contract;
use Opcoes\Support\Finance\MarketData;
use Opcoes\Support\Finance\Online;
use Opcoes\Support\Finance\ReferenceRates;
use Opcoes\Support\Pager;

/**
 * Mercados & estatísticas dos ativos subjacentes dos contratos.
 */
final class MarketController
{
    public function index(): View
    {
        Auth::user();

        $online = Online::is();
        [$rfr, $rfrLabel] = ReferenceRates::riskFreeRate();

        $perPage = max(1, (int) config('pagination.markets_per_page', 20));
        $total = Contract::countDistinctAtivos();
        $pages = max(1, (int) ceil($total / $perPage));

        $page = max(1, min((int) request()->integer('page', 1), $pages));

        $ativos = $total > 0
            ? Contract::distinctAtivosPage($perPage, ($page - 1) * $perPage)
            : [];

        $historyDays = (int) config('finance.history_days', 365);
        $chartDays = (int) config('finance.chart_days', 365);

        $underlyings = [];

        foreach ($ativos as $ativo) {
            if (!$online) {
                $closes = [];
                $stats = null;
                $symbol = '?';
            } else {
                $history = MarketData::closes((string) $ativo, $historyDays);
                $stats = count($history) >= 30 ? MarketData::stats((string) $ativo, $historyDays) : null;
                $symbol = MarketData::yahooSymbol((string) $ativo);
            }

            $chartCloses = $online ? MarketData::closes((string) $ativo, $chartDays) : [];

            $underlyings[] = [
                'ativo' => (string) $ativo,
                'symbol' => $symbol,
                'spot' => $chartCloses !== [] ? (float) end($chartCloses) : null,
                'stats' => $stats ?? null,
                // Só o lado numérico do gráfico interessa ao canvas JS.
                'closes' => array_values(array_slice($chartCloses, -$chartDays)),
            ];
        }

        return view('markets.index', [
            'pageTitle' => 'Mercados & Estatísticas - Opções B3',
            'activeNav' => 'mercados',
            'online' => $online,
            'rfr' => $rfr,
            'rfr_label' => $rfrLabel,
            'underlyings' => $underlyings,
            'pagination' => Pager::info($total, $perPage, $page, ['ativo', 'ativos']),
        ]);
    }
}
