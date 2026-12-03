@extends('layouts.main')

@php($oldValues = $oldValues ?? [])
@php($contract = $contract ?? null)
@php($analysis = $analysis ?? null)
@php($online = $online ?? false)
@php($spotData = $spotData ?? [])
@php($editing = $contract !== null)

@php($currentSpot = 0.0)
@php($ativoAtual = $contract?->ativo ?? '')

@if ($editing && $online && isset($spotData[$ativoAtual]))
    @php($currentSpot = (float) $spotData[$ativoAtual]['spot'])
@endif

@section('content')
    <div class="page-header">
        <h1>{{ $editing ? 'Editar contrato' : 'Novo contrato de opção' }}</h1>
        <small><a href="/contratos" class="muted">&larr; Voltar à lista</a></small>
    </div>

    <form class="form form-card" method="post" action="{{ $editing ? '/contratos/' . (int) $contract->id : '/contratos' }}" novalidate>
        @csrf

        <div class="form-row">
            <div class="form-group">
                <label for="ativo">Ativo subjacente *</label>
                <input type="text" id="ativo" name="ativo" value="{{ old('ativo', $oldValues['ativo'] ?? '') }}" placeholder="Ex: PETR4, ITUB4, IVVB11" maxlength="20" required />
                @if ($errors->has('ativo'))
                    <span class="field-error">{{ $errors->first('ativo') }}</span>
                @endif
            </div>

            <div class="form-group">
                <label for="tipo_opcao">Tipo de opção *</label>
                <select id="tipo_opcao" name="tipo_opcao" required>
                    <option value="">Selecione…</option>
                    <option value="CALL" {{ old('tipo_opcao', $oldValues['tipo_opcao'] ?? '') === 'CALL' ? 'selected' : '' }}>CALL (direito de compra)</option>
                    <option value="PUT" {{ old('tipo_opcao', $oldValues['tipo_opcao'] ?? '') === 'PUT' ? 'selected' : '' }}>PUT (direito de venda)</option>
                </select>
                @if ($errors->has('tipo_opcao'))
                    <span class="field-error">{{ $errors->first('tipo_opcao') }}</span>
                @endif
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="preco_exercicio">Preço exercício (strike) *</label>
                <input type="number" id="preco_exercicio" name="preco_exercicio" step="0.01" min="0.01" value="{{ old('preco_exercicio', $oldValues['preco_exercicio'] ?? '') }}" required />
                @if ($errors->has('preco_exercicio'))
                    <span class="field-error">{{ $errors->first('preco_exercicio') }}</span>
                @endif
            </div>

            <div class="form-group">
                <label for="data_vencto">Data de vencimento *</label>
                <input type="date" id="data_vencto" name="data_vencto" value="{{ old('data_vencto', $oldValues['data_vencto'] ?? '') }}" required />
                @if ($errors->has('data_vencto'))
                    <span class="field-error">{{ $errors->first('data_vencto') }}</span>
                @endif
            </div>
        </div>

        <div class="form-group">
            <label for="preco_atual">Preço atual de mercado *</label>
            <input type="number" id="preco_atual" name="preco_atual" step="0.0001" min="0" value="{{ old('preco_atual', $oldValues['preco_atual'] ?? '') }}" required />
            @if ($errors->has('preco_atual'))
                <span class="field-error">{{ $errors->first('preco_atual') }}</span>
            @endif
        </div>

        <div class="form-group">
            <label for="spot">Spot do ativo <small class="muted">(opcional — para usar preço de mercado, deixar vazio)</small></label>
            <input type="number" id="spot" name="spot" step="0.0001" min="0" value="{{ round($currentSpot, 2) }}"
                placeholder="Deixe vazio para usar preço do Yahoo (requer Conexão)" />
        </div>

        <div class="form-grid-row">
            <button type="submit" class="btn btn-primary">{{ $editing ? 'Salvar' : 'Cadastrar' }}</button>

            @if ($editing)
                <a class="btn btn-ghost" href="/contratos">Cancelar</a>
            @endif

            <button type="button" class="btn btn-ghost btn-sm btn-bs-preview" id="btn-bs-preview">📈 Análise BS</button>
        </div>

        <div id="bs-preview" class="bs-panel">
            @include('contracts.bs-preview', [
                'analysis' => $analysis,
                'merc' => (float) ($oldValues['preco_atual'] ?? 0),
                'initial' => true,
            ])
        </div>
    </form>
@endsection
