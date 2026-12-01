@extends('layouts.main')

@php($underlyings = $underlyings ?? [])

@section('content')
    <div class="page-header">
        <h1>Mercados & Estatísticas</h1>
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
            <p class="empty">Sem conexão com o Yahoo Finance. As estatísticas de mercado só aparecem online.</p>
        </section>
    @else
        @foreach ($underlyings as $u)
            @php($hasStats = $u['stats'] !== null)

            <section class="panel">
                <div class="panel-header">
                    <h2>{{ $u['ativo'] }} <small class="muted">({{ $u['symbol'] }})</small></h2>
                    @if ($u['spot'] !== null)
                        <span>Spot: R$ {{ money((float) $u['spot'], 4) }}</span>
                    @endif
                </div>

                @if (!$hasStats)
                    <p class="empty">Histórico insuficiente para estatísticas.</p>
                @else
                    <div class="stats-grid">
                        <div class="stat-card">
                            <span class="stat-label">Retorno anualizado</span>
                            <span class="stat-value">{{ round((float) $u['stats']['annualized_return'] * 100, 2) }}%</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Volatilidade anualizada</span>
                            <span class="stat-value">{{ round((float) $u['stats']['volatility'] * 100, 2) }}%</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Sharpe</span>
                            <span class="stat-value">{{ round((float) $u['stats']['sharpe'], 3) }}</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Sortino</span>
                            <span class="stat-value">{{ round((float) $u['stats']['sortino'], 3) }}</span>
                        </div>
                    </div>
                @endif

                @if ($u['closes'] !== [])
                    <canvas class="price-chart" width="600" height="250" data-closes="{{ e(json_encode($u['closes'], JSON_THROW_ON_ERROR)) }}"></canvas>
                @endif
            </section>
        @endforeach

        @include('partials.pager', ['pagination' => $pagination ?? null])
    @endif
@endsection
