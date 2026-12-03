@extends('layouts.main')

@php($positions = $positions ?? [])
@php($filter = $filter ?? '')

@section('content')
    <div class="page-header">
        <h1>Posições</h1>
        <a class="btn btn-primary" href="/posicoes/novo">Nova posição</a>
    </div>

    <section class="panel">
        <div style="display:flex;gap:.5rem;margin-bottom:1rem;">
            <a class="btn btn-ghost btn-sm {{ $filter === '' ? 'active' : '' }}" href="/posicoes">Todas</a>
            <a class="btn btn-ghost btn-sm {{ $filter === 'ABERTA' ? 'active' : '' }}" href="/posicoes?status=ABERTA">Abertas</a>
            <a class="btn btn-ghost btn-sm {{ $filter === 'FECHADA' ? 'active' : '' }}" href="/posicoes?status=FECHADA">Fechadas</a>
        </div>

        @if ($positions === [])
            <p class="empty">Nenhuma posição encontrada.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Contrato</th>
                            <th>Tipo</th>
                            <th class="num">Strike</th>
                            <th>Vencimento</th>
                            <th class="num">Qtd. Total</th>
                            <th class="num">Qtd. Aberta</th>
                            <th class="num">Preço médio</th>
                            <th>Data de Abertura</th>
                            <th>Status</th>
                            <th class="num">Resultado</th>
                            <th>Ações</th>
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
                                <td>{{ br_date($p->contract?->data_vencto, false) }}</td>
                                <td class="num">{{ (int) $p->quantidade_total }}</td>
                                <td class="num">{{ (int) $p->quantidade_aberta }}/{{ (int) $p->quantidade_total }}</td>
                                <td class="num">R$ {{ money((float) $p->preco_medio, 4) }}</td>
                                <td>{{ br_date($p->data_abertura) }}</td>
                                <td>
                                    @if ($p->isOpen())
                                        <span class="badge badge-aberta">Aberta</span>
                                    @else
                                        <span class="badge badge-fechada">Fechada</span>
                                    @endif
                                </td>
                                <td class="num {{ $pnl === null ? '' : ($pnl >= 0 ? 'text-up' : 'text-down') }}">
                                    @if ($pnl === null)
                                        &mdash;
                                    @else
                                        {{ $pnl >= 0 ? '+' : '-' }}R$ {{ money(abs($pnl)) }}
                                    @endif
                                </td>
                                <td>
                                    @if ($p->isOpen())
                                        <a class="btn btn-ghost btn-sm" href="/posicoes/{{ (int) $p->id }}/fechar">Fechar</a>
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

    @include('partials.pager', ['pagination' => $pagination ?? null])
@endsection
