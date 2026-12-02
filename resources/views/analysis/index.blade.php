@extends('layouts.main')

@section('content')
    <div class="page-header">
        <h1>Análise &amp; Risco</h1>
        @if ($online)
            <span class="badge badge-aberta">Conectado</span>
            <small class="muted">RF: {{ $rfr_label }} ({{ round((float) $rfr * 100, 4) }}%)</small>
        @else
            <span class="badge badge-fechada">Offline</span>
            <small class="muted">&mdash;</small>
        @endif
    </div>

    @if (!$online)
        <section class="panel">
            <p class="empty">Para as análises de risco é preciso conexão com o Yahoo Finance e com a FRED.</p>
        </section>
    @else
        <section class="panel">
            <div class="panel-header">
                <h2>Gregos da carteira</h2>
                <small class="muted">Preço teórico, vol e gregos das posições abertas</small>
            </div>

            @if ($greeks === null || !$greeks['has_value'])
                <p class="empty">Sem posições abertas com dados de mercado.</p>
            @else
                <div class="stats-grid">
                    <div class="stat-card"><span class="stat-label">Delta</span><span class="stat-value">{{ $greeks['delta'] }}</span></div>
                    <div class="stat-card"><span class="stat-label">Gamma</span><span class="stat-value">{{ $greeks['gamma'] }}</span></div>
                    <div class="stat-card"><span class="stat-label">Vega</span><span class="stat-value">{{ $greeks['vega'] }}</span></div>
                    <div class="stat-card"><span class="stat-label">Theta</span><span class="stat-value">{{ $greeks['theta'] }}</span></div>
                </div>

                @if (($greeks['incomplete'] ?? 0) > 0)
                    <p class="empty" style="font-size: .85rem">Sem dados de mercado para {{ (int) $greeks['incomplete'] }} dos ativos.</p>
                @endif

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Ativo</th>
                                <th class="num">Qtd</th>
                                <th class="num">Delta</th>
                                <th class="num">Gamma</th>
                                <th class="num">Vega</th>
                                <th class="num">Theta</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($greeks['details'] as $row)
                                <tr>
                                    <td>{{ $row['ativo'] }}</td>
                                    <td class="num">{{ (int) $row['qtd'] }}</td>
                                    <td class="num">{{ $row['delta'] }}</td>
                                    <td class="num">{{ $row['gamma'] }}</td>
                                    <td class="num">{{ $row['vega'] }}</td>
                                    <td class="num">{{ $row['theta'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2>Vendas realizadas</h2>
                <small class="muted">Estatísticas das transações de VENDA fechadas</small>
            </div>

            @if ($tradeMetrics === null)
                <p class="empty">Ainda não há vendas suficientes para calcular métricas (mínimo: 2).</p>
            @else
                <div class="stats-grid">
                    <div class="stat-card"><span class="stat-label">Vendas</span><span class="stat-value">{{ (int) $tradeMetrics['count'] }}</span></div>
                    <div class="stat-card"><span class="stat-label">P&amp;L total</span><span class="stat-value">R$ {{ money((float) $tradeMetrics['total_pnl']) }}</span></div>
                    <div class="stat-card"><span class="stat-label">Taxa de acerto</span><span class="stat-value">{{ (int) $tradeMetrics['win_rate'] }}%</span></div>
                    <div class="stat-card"><span class="stat-label">Sharpe</span><span class="stat-value">{{ $tradeMetrics['sharpe'] }}</span></div>
                    <div class="stat-card"><span class="stat-label">Sortino</span><span class="stat-value">{{ $tradeMetrics['sortino'] }}</span></div>
                    <div class="stat-card"><span class="stat-label">Calmar</span><span class="stat-value">{{ $tradeMetrics['calmar'] }}</span></div>

                    @if ($tradeMetrics['kelly'] !== null)
                        <div class="stat-card"><span class="stat-label">Kelly %</span><span class="stat-value">{{ round((float) $tradeMetrics['kelly'], 1) }}%</span></div>
                    @endif
                </div>

                <p class="empty" style="font-size:.85rem">{{ $tradeMetrics['kelly_note'] }}</p>
            @endif
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2>Benchmark</h2>
                <small class="muted">Regressão do portfólio contra {{ config('finance.benchmark_b3', 'IBOV') }}</small>
            </div>

            @if ($benchmark === null)
                <p class="empty">Histórico insuficiente para beta/alpha (mínimo: 40 dias).</p>
            @else
                <div class="stats-grid">
                    <div class="stat-card"><span class="stat-label">Beta</span><span class="stat-value">{{ $benchmark['beta'] }}</span></div>
                    <div class="stat-card"><span class="stat-label">Alpha (diário)</span><span class="stat-value">{{ round((float) $benchmark['alpha'] * 100, 4) }}%</span></div>
                    <div class="stat-card"><span class="stat-label">R²</span><span class="stat-value">{{ $benchmark['r_squared'] }}</span></div>
                    <div class="stat-card"><span class="stat-label">Observações</span><span class="stat-value">{{ (int) $benchmark['n'] }}</span></div>
                </div>

                @if (($rollingBeta = $rollingBeta ?? null) !== null)
                    <p class="empty" style="font-size:.85rem">Beta móvel: {{ $rollingBeta['last_beta'] }} (janela de {{ (int) $rollingBeta['windows'] }} dias)</p>
                @endif
            @endif
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2>Fama-French 5 fatores</h2>
                <small class="muted">Regressão multi-fator diária (dados Ken French)</small>
            </div>

            @if (($factor5['zip_unavailable'] ?? false) === true)
                <p class="empty">{{ $factor5['zip_note'] ?? 'ext-zip ausente' }}</p>
            @elseif (($factor5['returns_unavailable'] ?? false) === true)
                <p class="empty">{{ $factor5['returns_note'] ?? 'Sem retornos de portfólio' }}</p>
            @elseif (($factor5['ff_info'] ?? null) !== null)
                <p class="empty">Erro ao baixar os fatores: {{ $factor5['ff_info'] }}</p>
            @elseif (($factor5['loadings'] ?? []) === [])
                <p class="empty">{{ $factor5['ff_note'] ?? 'Histórico insuficiente para a regressão multifator.' }}</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Fator</th>
                                <th class="num">Loading</th>
                                <th class="num">p-valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($factor5['loadings'] as $factor => $loading)
                                <tr>
                                    <td>{{ $factor }}</td>
                                    <td class="num">{{ round((float) $loading, 5) }}</td>
                                    <td class="num">{{ round((float) ($factor5['p_values'][$factor] ?? 0), 4) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="empty" style="font-size:.85rem">
                    R²: {{ round((float) $factor5['r_squared'], 4) }} &mdash;
                    N: {{ (int) $factor5['n'] }} dias, dados Fama-French em % ao dia.
                </p>
            @endif
        </section>
    @endif
@endsection
