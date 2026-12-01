@extends('layouts.main')

@section('content')
    <div class="page-header">
        <h1>Dashboard</h1>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-label">Posições abertas</span>
            <span class="stat-value">{{ $stats['positions'] }}</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Quantia investida</span>
            <span class="stat-value">R$ {{ money($stats['invested']) }}</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Resultado não realizado</span>
            <span class="stat-value {{ $stats['pnl'] >= 0 ? 'text-up' : 'text-down' }}">
                {{ $stats['pnl'] >= 0 ? '+' : '-' }}R$ {{ money(abs($stats['pnl'])) }}
            </span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Transações registradas</span>
            <span class="stat-value">{{ $stats['trades'] }}</span>
        </div>
    </div>

    <section class="panel">
        <div class="panel-header">
            <h2>Posições ativas</h2>
            <a class="btn btn-primary btn-sm" href="/posicoes/novo">+ Nova posição</a>
        </div>

        @if ($positions === [])
            <p class="empty">Nenhuma posição aberta. <a href="/posicoes/novo">Abra uma nova posição</a>.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Contrato</th>
                            <th>Tipo</th>
                            <th class="num">Strike</th>
                            <th>Vencimento</th>
                            <th class="num">Qtd. aberta</th>
                            <th class="num">Preço médio</th>
                            <th class="num">Mercado</th>
                            <th class="num">Resultado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($positions as $p)
                            @php($pnl = $p->unrealizedPnl())
                            <tr>
                                <td><strong>{{ e($p->contract?->ativo ?? '') }}</strong></td>
                                <td>
                                    <span class="badge badge-{{ strtolower((string) ($p->contract?->tipo_opcao ?? '')) }}">
                                        {{ e($p->contract?->tipo_opcao ?? '') }}
                                    </span>
                                </td>
                                <td class="num">R$ {{ money((float) ($p->contract?->preco_exercicio ?? 0)) }}</td>
                                <td>{{ br_date($p->contract?->data_vencto) }}</td>
                                <td class="num">{{ (int) $p->quantidade_aberta }}</td>
                                <td class="num">R$ {{ money((float) $p->preco_medio, 4) }}</td>
                                <td class="num">R$ {{ money($p->marketPrice(), 4) }}</td>
                                <td class="num {{ ($pnl ?? 0) >= 0 ? 'text-up' : 'text-down' }}">
                                    @if ($pnl !== null)
                                        {{ $pnl >= 0 ? '+' : '-' }}R$ {{ money(abs($pnl)) }}
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Transações recentes</h2>
            <a class="btn btn-ghost btn-sm" href="/transacoes">Ver todas</a>
        </div>

        @if ($transactions === [])
            <p class="empty">Nenhuma transação registrada ainda. <a href="/transacoes/novo">Registrar uma transação</a>.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Data/hora</th>
                            <th>Operação</th>
                            <th>Contrato</th>
                            <th class="num">Qtd.</th>
                            <th class="num">Preço</th>
                            <th class="num">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $t)
                            <tr>
                                <td>{{ br_date($t->data_transacao) }}</td>
                                <td>
                                    <span class="badge badge-{{ strtolower((string) $t->operacao) }}">
                                        {{ e($t->operacao) }}
                                    </span>
                                </td>
                                <td>
                                    {{ e($t->contract?->ativo ?? '') }}
                                    <span class="muted">({{ e($t->contract?->tipo_opcao ?? '') }})</span>
                                </td>
                                <td class="num">{{ (int) $t->quantidade }}</td>
                                <td class="num">R$ {{ money((float) $t->preco, 4) }}</td>
                                <td class="num">R$ {{ money($t->totalValue()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
