@extends('layouts.main')

@php($oldValues = $oldValues ?? [])

@section('content')
    <div class="page-header">
        <h1>Nova posição</h1>
        <small><a href="/posicoes" class="muted">&larr; Voltar</a></small>
    </div>

    <form class="form form-card" method="post" action="/posicoes" novalidate>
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
                <label for="quantidade">Quantidade *</label>
                <input type="number" id="quantidade" name="quantidade" value="{{ old('quantidade', $oldValues['quantidade'] ?? '') }}" required>
                @if ($errors->has('quantidade'))
                    <span class="field-error">{{ $errors->first('quantidade') }}</span>
                @endif
            </div>

            <div class="form-group">
                <label for="preco_medio">Preço médio *</label>
                <input type="number" step="0.0001" id="preco_medio" name="preco_medio" value="{{ old('preco_medio', $oldValues['preco_medio'] ?? '') }}" required>
                @if ($errors->has('preco_medio'))
                    <span class="field-error">{{ $errors->first('preco_medio') }}</span>
                @endif
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Abrir posição</button>
    </form>
@endsection
