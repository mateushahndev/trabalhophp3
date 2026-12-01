<?php

namespace Opcoes\Http\Controllers;

use Illuminate\View\View;
use Opcoes\Support\Finance\MarketData;
use Opcoes\Support\Finance\Online;
use Opcoes\Support\Finance\ReferenceRates;
use Opcoes\Support\Pager;

class MarketController
{
    // Ativos padrão da B3 mostrados em Mercados (standalone, sem depender de contratos)
    private const ATIVOS_B3 = [
        'IBOV',
        'PETR4',
        'VALE3',
        'ITUB4',
        'BBDC4',
        'ABEV3',
        'B3SA3',
        'WEGE3',
        'MGLU3',
        'RENT3',
    ];

    public function index(): View
    {
        $online = Online::is();
        [$rfr, $rfrLabel] = ReferenceRates::riskFreeRate();

        $perPage = max(1, (int) config('pagination.markets_per_page', 20));
        $total = count(self::ATIVOS_B3);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min((int) request()->integer('page', 1), $pages));

        $ativos = array_slice(self::ATIVOS_B3, ($page - 1) * $perPage, $perPage);

        $historyDays = (int) config('finance.history_days', 365);
        $chartDays = (int) config('finance.chart_days', 365);
        $underlyings = [];

        foreach ($ativos as $ativo) {
            if (!$online) {
                $stats = null;
                $symbol = '?';
                $chartCloses = [];
            } else {
                $history = MarketData::closes($ativo, $historyDays);
                $stats = count($history) >= 30 ? MarketData::stats($ativo, $historyDays) : null;
                $symbol = MarketData::yahooSymbol($ativo);
                $chartCloses = MarketData::closes($ativo, $chartDays);
            }

            $underlyings[] = [
                'ativo' => $ativo,
                'symbol' => $symbol,
                'spot' => $chartCloses !== [] ? (float) end($chartCloses) : null,
                'stats' => $stats,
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
