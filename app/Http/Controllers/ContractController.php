<?php

namespace Opcoes\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Opcoes\Models\Contract;
use Opcoes\Support\Finance\MarketData;
use Opcoes\Support\Finance\Online;
use Opcoes\Support\Finance\Options;
use Opcoes\Support\Finance\ReferenceRates;
use Opcoes\Support\Pager;

final class ContractController
{
    public function index(): View
    {
        $contracts = Contract::paginateList();

        return view('contracts.index', [
            'pageTitle' => 'Contratos - Opções B3',
            'activeNav' => 'contratos',
            'contracts' => $contracts->items(),
            'pagination' => Pager::from($contracts, Contract::LABELS),
        ]);
    }

    public function create(): View
    {
        return view('contracts.form', [
            'pageTitle' => 'Novo contrato - Opções B3',
            'activeNav' => 'contratos',
            'contract' => null,
            'oldValues' => [],
            'analysis' => null,
            'spotData' => $this->spotData(),
            'rfr' => $this->riskFreeRate(),
            'online' => Online::is(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateContract($request);

        $contract = new Contract();
        $contract->ativo = strtoupper(trim((string) $data['ativo']));
        $contract->tipo_opcao = strtoupper((string) $data['tipo_opcao']);
        $contract->preco_exercicio = round((float) $data['preco_exercicio'], 2);
        $contract->data_vencto = (string) $data['data_vencto'];
        $contract->preco_atual = round((float) $data['preco_atual'], 4);
        $contract->save();

        return redirect('/contratos')->with('success', 'Contrato cadastrado com sucesso!');
    }

    public function edit(Request $request, int $id): View
    {
        $contract = Contract::query()->findOrFail($id);

        $rfr = Online::is()
            ? (float) ReferenceRates::riskFreeRate()[0]
            : (float) config('finance.risk_free_fallback', 0.14);

        $analysis = null;
        $spotData = [];

        if (Online::is()) {
            $closes = MarketData::closes((string) $contract->ativo, 252);

            if ($closes !== []) {
                $spot = end($closes);
                $vol = MarketData::annualizedVolatility($closes) ?? (float) config('finance.vol_fallback', 0.35);
                $analysis = Options::analyze($contract->optionSpec(), (float) $spot, (float) $vol, (float) $rfr);

                $spotData[(string) $contract->ativo] = ['spot' => $spot, 'vol' => $vol];
            }
        }

        return view('contracts.form', [
            'pageTitle' => 'Editar contrato - Opções B3',
            'activeNav' => 'contratos',
            'contract' => $contract,
            'oldValues' => [
                'ativo' => (string) $contract->ativo,
                'tipo_opcao' => (string) $contract->tipo_opcao,
                'preco_exercicio' => (string) $contract->preco_exercicio,
                'data_vencto' => $this->vencto($contract),
                'preco_atual' => (string) $contract->preco_atual,
            ],
            'spotData' => $spotData,
            'rfr' => $rfr,
            'analysis' => $analysis,
            'online' => Online::is(),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $contract = Contract::query()->findOrFail($id);

        $data = $this->validateContract($request);

        $contract->ativo = strtoupper(trim((string) $data['ativo']));
        $contract->tipo_opcao = strtoupper((string) $data['tipo_opcao']);
        $contract->preco_exercicio = round((float) $data['preco_exercicio'], 2);
        $contract->data_vencto = (string) $data['data_vencto'];
        $contract->preco_atual = round((float) $data['preco_atual'], 4);
        $contract->save();

        return redirect('/contratos')->with('success', 'Contrato atualizado com sucesso!');
    }

    public function preview(Request $request): View
    {
        $ativo = trim((string) $request->query('ativo', ''));
        $tipo = strtoupper((string) $request->query('tipo', 'CALL'));
        $strike = (float) $request->query('strike', 0);
        $vencto = (string) $request->query('vencto', '');
        $merc = (float) $request->query('merc', 0);
        $spotIn = (string) $request->query('spot', '');
        $volIn = (string) $request->query('vol', '');

        $spot = null;

        if ($spotIn !== '' && is_numeric($spotIn) && (float) $spotIn > 0) {
            $spot = (float) $spotIn;
        } elseif ($ativo !== '') {
            $spot = MarketData::spot($ativo);
        }

        $vol = null;

        if ($volIn !== '' && is_numeric($volIn) && (float) $volIn > 0) {
            $vol = ((float) $volIn) / 100.0;
        } elseif ($ativo !== '') {
            $vol = MarketData::annualizedVolatility(MarketData::closes($ativo, 252))
                ?? (float) config('finance.vol_fallback', 0.35);
        }

        $rfr = (float) config('finance.risk_free_fallback', 0.14);

        $analysis = null;
        $notice = null;

        if ($strike <= 0) {
            $notice = 'Preencha pelo menos o strike para ver a análise.';
        } elseif ($spot === null || $spot <= 0 || $vol === null || $vol <= 0) {
            $notice = 'Insira o spot e a volatilidade (ou deixe vazio com conexão ativa).';
        } else {
            $spec = [
                'tipo_opcao' => in_array($tipo, ['CALL', 'PUT'], true) ? $tipo : 'CALL',
                'preco_exercicio' => $strike,
                'data_vencto' => $vencto,
                'preco_atual' => $merc,
            ];

            $analysis = Options::analyze($spec, (float) $spot, (float) $vol, $rfr);
            $notice = $analysis === null ? 'Não foi possível calcular a análise BS. Verifique os parâmetros.' : null;
        }

        return view('contracts.bs-preview', [
            'analysis' => $analysis,
            'notice' => $notice,
            'merc' => $merc,
        ]);
    }

    private function spotData(): array
    {
        if (!Online::is()) {
            return [];
        }

        $result = [];

        foreach (Contract::distinctAtivos() as $ativo) {
            $closes = MarketData::closes((string) $ativo, 50);

            if ($closes !== []) {
                $result[(string) $ativo] = [
                    'spot' => end($closes),
                    'vol' => (float) (MarketData::annualizedVolatility($closes) ?? config('finance.vol_fallback', 0.35)),
                ];
            }
        }

        return $result;
    }

    private function riskFreeRate(): float
    {
        return Online::is()
            ? (float) ReferenceRates::riskFreeRate()[0]
            : (float) config('finance.risk_free_fallback', 0.14);
    }

    private function validateContract(Request $request): array
    {
        return $request->validate([
            'ativo' => ['required', 'min:2', 'max:20'],
            'tipo_opcao' => ['required', 'in:CALL,PUT'],
            'preco_exercicio' => ['required', 'numeric', 'gt:0'],
            'data_vencto' => ['required', 'date'],
            'preco_atual' => ['required', 'numeric', 'gte:0'],
        ], [
            'ativo.required' => 'O campo Ativo é obrigatório.',
            'ativo.min' => 'O campo Ativo tem de ter pelo menos 2 caracteres.',
            'ativo.max' => 'O campo Ativo não pode ultrapassar os 20 caracteres.',
            'tipo_opcao.required' => 'O campo Tipo de opção é obrigatório.',
            'preco_exercicio.required' => 'O campo Strike é obrigatório.',
            'preco_exercicio.numeric' => 'O campo Strike deve ser um número.',
            'preco_exercicio.gt' => 'O Strike deve ser um valor positivo.',
            'data_vencto.required' => 'O campo Vencimento é obrigatório.',
            'data_vencto.date' => 'O campo Vencimento não é uma data válida.',
            'preco_atual.required' => 'O campo Preço atual é obrigatório.',
            'preco_atual.numeric' => 'O campo Preço atual deve ser um número.',
            'preco_atual.gte' => 'O Preço atual não pode ser negativo.',
        ], [
            'ativo' => 'Ativo',
            'tipo_opcao' => 'Tipo de opção',
            'preco_exercicio' => 'Strike',
            'data_vencto' => 'Vencimento',
            'preco_atual' => 'Preço atual',
        ]);
    }

    private function vencto(Contract $contract): string
    {
        $date = $contract->data_vencto;

        return $date instanceof \DateTimeInterface ? $date->format('Y-m-d') : (string) $date;
    }
}
