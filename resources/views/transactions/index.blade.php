@extends('layouts.main')

@php($transactions = $transactions ?? [])

@section('content')
    <div class="page-header">
        <h1>Transações</h1>
        <a class="btn btn-primary" href="/transacoes/novo">+ Nova transação</a>
    </div>

    <section class="panel">
        @if ($transactions === [])
            <p class="empty">Nenhuma transação encontrada.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Operação</th>
                            <th>Contrato</th>
                            <th>Vencimento</th>
                            <th class="num">Qtd.</th>
                            <th class="num">Preço</th>
                            <th class="num">Comissão</th>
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
                                    ({{ e($t->contract?->tipo_opcao ?? '') }} R$ {{ money((float) ($t->contract?->preco_exercicio ?? 0)) }})
                                </td>
                                <td>{{ br_date($t->contract?->data_vencto, false) }}</td>
                                <td class="num">{{ (int) $t->quantidade }}</td>
                                <td class="num">R$ {{ money((float) $t->preco, 4) }}</td>
                                <td class="num"><strong>R$ {{ money((float) $t->comissao, 2) }}</strong></td>
                                <td class="num">R$ {{ money($t->totalValue()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @include('partials.pager', ['pagination' => $pagination ?? null])
@endsection
