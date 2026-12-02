<?php

namespace Opcoes\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Opcoes\Models\Position;
use Opcoes\Support\Finance\Analysis as FinanceAnalysis;
use Opcoes\Support\Finance\MarketData;
use Opcoes\Support\Finance\Online;
use Opcoes\Support\Finance\Options;
use Opcoes\Support\Finance\ReferenceRates;

class AnalysisController
{
    public function index(): View
    {
        $userId = (int) Auth::id();

        $online = Online::is();
        [$rfr, $rfrLabel] = ReferenceRates::riskFreeRate();

        $openPositions = Position::openForUser($userId);
        $greeks = null;

        if ($openPositions !== [] && $online) {
            $specs = [];
            $assets = [];

            foreach ($openPositions as $position) {
                $spec = $position->optionSpec();

                if ($spec === []) {
                    continue;
                }

                $assets[$spec['ativo']] = true;
                $specs[] = $spec;
            }

            $marketCache = [];

            foreach (array_keys($assets) as $asset) {
                $closes = MarketData::closes((string) $asset, (int) config('finance.history_days', 365));

                $marketCache[(string) $asset] = $closes !== [] ? [
                    'spot' => end($closes),
                    'vol' => MarketData::annualizedVolatility($closes) ?? (float) config('finance.vol_fallback', 0.35),
                ] : null;
            }

            $provider = static function (string $asset) use ($marketCache, $rfr): ?array {
                if (!isset($marketCache[$asset]) || $marketCache[$asset] === null) {
                    return null;
                }

                return $marketCache[$asset] + ['rfr' => $rfr];
            };

            $greeks = Options::portfolioGreeks($specs, $provider);
        }

        $tradeMetrics = $online ? FinanceAnalysis::tradeMetrics($userId) : null;
        $benchmark = $online ? FinanceAnalysis::benchmark($userId) : null;
        $rollingBeta = $online ? FinanceAnalysis::rollingBeta($userId) : null;

        $factor5 = $online
            ? FinanceAnalysis::factorModel5F($userId)
            : ['zip_unavailable' => true, 'zip_note' => 'Sem conexão — dados diários indisponíveis.'];

        return view('analysis.index', [
            'pageTitle' => 'Análise & Risco - Opções B3',
            'activeNav' => 'analise',
            'online' => $online,
            'rfr' => $rfr,
            'rfr_label' => $rfrLabel,
            'greeks' => $greeks,
            'tradeMetrics' => $tradeMetrics,
            'benchmark' => $benchmark,
            'rollingBeta' => $rollingBeta,
            'factor5' => $factor5,
        ]);
    }
}
