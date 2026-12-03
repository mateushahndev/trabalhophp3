@extends('layouts.main')

@php($oldValues = $oldValues ?? [])

@section('content')
    <div class="page-header">
        <h1>Nova transação</h1>
        <small><a href="/transacoes" class="muted">&larr; Voltar</a></small>
    </div>

    <form class="form form-card" method="post" action="/transacoes" novalidate>
        @csrf

        @if ($errors->has('_global'))
            <div class="flash flash-error">{{ $errors->first('_global') }}</div>
        @endif

        <div class="form-group">
            <label for="contrato_id">Contrato *</label>
            <select id="contrato_id" name="contrato_id" required>
                <option value="">Selecione...</option>

                @foreach ($contracts as $c)
                    <option value="{{ (int) $c['id'] }}" @selected((string) old('contrato_id', $oldValues['contrato_id'] ?? '') === (string) $c['id'])>
                        {{ e($c['label']) }} - {{ e($c['data_vencto']) }}
                    </option>
                @endforeach
            </select>
            @if ($errors->has('contrato_id'))
                <span class="field-error">{{ $errors->first('contrato_id') }}</span>
            @endif
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="operacao">Operação *</label>
                <select id="operacao" name="operacao">
                    <option value="COMPRA" @selected((string) old('operacao', $oldValues['operacao'] ?? '') === 'COMPRA')>COMPRA</option>
                    <option value="VENDA" @selected((string) old('operacao', $oldValues['operacao'] ?? '') === 'VENDA')>VENDA</option>
                </select>
                @if ($errors->has('operacao'))
                    <span class="field-error">{{ $errors->first('operacao') }}</span>
                @endif
            </div>

            <div class="form-group">
                <label for="quantidade">Quantidade *</label>
                <input type="number" id="quantidade" name="quantidade" value="{{ old('quantidade', $oldValues['quantidade'] ?? '') }}" required>
                @if ($errors->has('quantidade'))
                    <span class="field-error">{{ $errors->first('quantidade') }}</span>
                @endif
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="preco">Preço *</label>
                <input type="number" step="0.01" id="preco" name="preco" value="{{ old('preco', $oldValues['preco'] ?? '') }}" required>
                @if ($errors->has('preco'))
                    <span class="field-error">{{ $errors->first('preco') }}</span>
                @endif
            </div>

            <div class="form-group">
                <label for="comissao">Comissão</label>
                <input type="number" step="0.01" id="comissao" name="comissao" value="{{ old('comissao', $oldValues['comissao'] ?? '0') }}">
                @if ($errors->has('comissao'))
                    <span class="field-error">{{ $errors->first('comissao') }}</span>
                @endif
            </div>
        </div>

        <div class="form-group">
            <label for="data_transacao">Data/hora</label>
            <input type="datetime-local" id="data_transacao" name="data_transacao" value="{{ old('data_transacao', $oldValues['data_transacao'] ?? '') }}">
            @if ($errors->has('data_transacao'))
                <span class="field-error">{{ $errors->first('data_transacao') }}</span>
            @endif
        </div>

        <button type="submit" class="btn btn-primary">Registrar</button>
    </form>
@endsection
