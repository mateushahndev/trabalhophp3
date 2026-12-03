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

final class PositionController
{
    public function index(Request $request): View
    {
        $userId = (int) Auth::id();
        $filter = strtoupper((string) $request->query('status', ''));

        if (!\in_array($filter, ['ABERTA', 'FECHADA'], true)) {
            $filter = '';
        }

        $positions = Position::paginateForUser($userId, $filter ?: null);

        return view('positions.index', [
            'pageTitle' => 'Posições - Opções B3',
            'activeNav' => 'posicoes',
            'positions' => $positions->items(),
            'pagination' => Pager::from($positions, Position::LABELS),
            'filter' => $filter,
        ]);
    }

    public function create(): View
    {
        return view('positions.form', [
            'pageTitle' => 'Nova posição - Opções B3',
            'activeNav' => 'posicoes',
            'contracts' => $this->contractOptions(),
            'oldValues' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $userId = (int) Auth::id();

        $data = $this->validatePosition($request);
        $this->ensureContract($data['contrato_id']);

        try {
            Position::open(
                $userId,
                (int) $data['contrato_id'],
                (int) $data['quantidade'],
                (float) $data['preco_medio'],
            );
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                '_global' => $e->getMessage(),
            ])->setRedirection('/posicoes/novo')->withInput();
        }

        return redirect('/posicoes')->with('success', 'Posição aberta com sucesso!');
    }

    public function closeForm(Request $request, int $id): View
    {
        $position = Position::query()->with('contract')->findOrFail($id);

        $this->assertOwnPosition($position);

        return view('positions.close-form', [
            'pageTitle' => 'Fechar posição - Opções B3',
            'activeNav' => 'posicoes',
            'position' => $position,
            'oldValues' => ['quantidade' => (string) $position->quantidade_aberta],
        ]);
    }

    public function close(Request $request, int $id): RedirectResponse
    {
        $userId = (int) Auth::id();

        $position = Position::query()->findOrFail($id);
        $this->assertOwnPosition($position, $userId);

        $data = $request->validate([
            'quantidade' => ['required', 'integer', 'min:1'],
            'preco' => ['required', 'numeric', 'gt:0'],
        ], [
            'quantidade.required' => 'A quantidade é obrigatória.',
            'quantidade.integer' => 'A quantidade deve ser um número inteiro.',
            'quantidade.min' => 'A quantidade mínima é 1.',
            'preco.required' => 'O preço de venda é obrigatório.',
            'preco.numeric' => 'O preço de venda deve ser um número.',
            'preco.gt' => 'O preço de venda deve ser positivo.',
        ], [
            'quantidade' => 'Quantidade',
            'preco' => 'Preço de venda',
        ]);

        $quantidade = (int) $data['quantidade'];

        if ($quantidade > (int) $position->quantidade_aberta) {
            throw ValidationException::withMessages([
                'quantidade' => sprintf(
                    'A quantidade de venda (%d) supera a posição aberta (%d).',
                    $quantidade,
                    (int) $position->quantidade_aberta,
                ),
            ])->setRedirection(sprintf('/posicoes/%d/fechar', $id))->withInput();
        }

        Transaction::record(
            $userId,
            (int) $position->contrato_id,
            'VENDA',
            $quantidade,
            (float) $data['preco'],
        );

        return redirect('/posicoes')->with('success', 'Posição fechada com sucesso!');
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

    private function validatePosition(Request $request): array
    {
        return $request->validate([
            'contrato_id' => ['required', 'integer'],
            'quantidade' => ['required', 'integer', 'gt:0'],
            'preco_medio' => ['required', 'numeric', 'gt:0'],
        ], [
            'contrato_id.required' => 'O campo Contrato é obrigatório.',
            'quantidade.required' => 'A quantidade é obrigatória.',
            'quantidade.integer' => 'A quantidade deve ser um número inteiro.',
            'quantidade.gt' => 'A quantidade deve ser positiva.',
            'preco_medio.required' => 'O preço médio é obrigatório.',
            'preco_medio.numeric' => 'O preço médio deve ser um número.',
            'preco_medio.gt' => 'O preço médio deve ser positivo.',
        ], [
            'contrato_id' => 'Contrato',
            'quantidade' => 'Quantidade',
            'preco_medio' => 'Preço médio',
        ]);
    }

    private function ensureContract(mixed $contractId): void
    {
        if (Contract::query()->whereKey((int) $contractId)->exists()) {
            return;
        }

        throw ValidationException::withMessages([
            'contrato_id' => 'Selecione um contrato válido.',
        ])->setRedirection('/posicoes/novo')->withInput();
    }

    private function assertOwnPosition(Position $position, ?int $userId = null): void
    {
        if ($userId === null) {
            $userId = (int) Auth::id();
        }

        abort_if((int) $position->usuario_id !== $userId, 404);
        abort_unless($position->isOpen(), 404);
    }
}
