<?php

namespace Opcoes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Opcoes\Models\Contract;
use Opcoes\Models\Position;
use Opcoes\Models\Transaction;
use Opcoes\Support\Pager;

final class TransactionController
{
    public function index(Request $request): View
    {
        $userId = (int) Auth::id();
        $filterOp = strtoupper((string) $request->query('operacao', ''));

        if (!\in_array($filterOp, ['COMPRA', 'VENDA'], true)) {
            $filterOp = '';
        }

        $transactions = Transaction::paginateForUser($userId, $filterOp ?: null);

        return view('transactions.index', [
            'pageTitle' => 'Transações - Opções B3',
            'activeNav' => 'transacoes',
            'transactions' => $transactions->items(),
            'pagination' => Pager::from($transactions, Transaction::LABELS),
            'filterOp' => $filterOp,
        ]);
    }

    public function create(): View
    {
        return view('transactions.form', [
            'pageTitle' => 'Nova transação - Opções B3',
            'activeNav' => 'transacoes',
            'contracts' => $this->contractOptions(),
            'oldValues' => [
                'contrato_id' => '',
                'operacao' => 'COMPRA',
                'quantidade' => '',
                'preco' => '',
                'comissao' => '0',
                'data_transacao' => \date('Y-m-d\TH:i'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();

        $data = $request->validate([
            'contrato_id' => ['required', 'integer'],
            'operacao' => ['required', 'in:COMPRA,VENDA'],
            'quantidade' => ['required', 'integer', 'gt:0'],
            'preco' => ['required', 'numeric', 'gte:0'],
            'comissao' => ['required', 'numeric', 'gte:0'],
            'data_transacao' => ['nullable', 'date'],
        ], [
            'contrato_id.required' => 'O campo Contrato é obrigatório.',
            'operacao.required' => 'O campo Operação é obrigatório.',
            'operacao.in' => 'A operação deve ser COMPRA ou VENDA.',
            'quantidade.required' => 'A quantidade é obrigatória.',
            'quantidade.integer' => 'A quantidade deve ser um número inteiro.',
            'quantidade.gt' => 'A quantidade deve ser positiva.',
            'preco.required' => 'O preço é obrigatório.',
            'preco.numeric' => 'O preço deve ser um número.',
            'comissao.required' => 'A comissão é obrigatória.',
            'comissao.numeric' => 'A comissão deve ser um número.',
            'data_transacao.date' => 'O campo Data/hora não é uma data válida.',
        ], [
            'contrato_id' => 'Contrato',
            'operacao' => 'Operação',
            'quantidade' => 'Quantidade',
            'preco' => 'Preço',
            'comissao' => 'Comissão',
            'data_transacao' => 'Data/hora',
        ]);

        if (!Contract::query()->whereKey((int) $data['contrato_id'])->exists()) {
            throw ValidationException::withMessages([
                'contrato_id' => 'Selecione um contrato válido.',
            ])->withInput();
        }

        $sqlDt = null;

        if (!empty($data['data_transacao'])) {
            foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s'] as $format) {
                $date = \DateTime::createFromFormat($format, (string) $data['data_transacao']);

                if ($date !== false) {
                    $sqlDt = $date->format('Y-m-d H:i:s');
                    break;
                }
            }

            if ($sqlDt === null) {
                throw ValidationException::withMessages([
                    'data_transacao' => 'Formato de data inválido.',
                ])->withInput();
            }
        }

        try {
            Transaction::record(
                $userId,
                (int) $data['contrato_id'],
                (string) $data['operacao'],
                (int) $data['quantidade'],
                (float) $data['preco'],
                (float) $data['comissao'],
                $sqlDt,
            );
        } catch (\DomainException $e) {
            throw ValidationException::withMessages([
                'quantidade' => $e->getMessage(),
            ])->withInput();
        }

        return redirect('/transacoes')->with('success', 'Transação registrada com sucesso!');
    }

    private function contractOptions(): array
    {
        return array_map(
            static fn (Contract $c): array => [
                'id' => (int) $c->id,
                'label' => sprintf('%s · %s · R$ %s', $c->ativo, $c->tipo_opcao, \money($c->preco_exercicio)),
                'ativo' => (string) $c->ativo,
                'data_vencto' => $c->data_vencto instanceof \DateTimeInterface
                    ? $c->data_vencto->format('d/m/Y')
                    : \br_date((string) $c->data_vencto),
            ],
            Contract::listAll(),
        );
    }
}
