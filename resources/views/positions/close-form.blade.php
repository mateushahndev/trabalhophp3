@extends('layouts.main')

@php($oldValues = $oldValues ?? [])

@section('content')
    <div class="page-header">
        <h1>Fechar posição</h1>
        <small><a href="/posicoes" class="muted">&larr; Voltar</a></small>
    </div>

    <div class="info-box">
        <strong>Resumo:</strong>
        <ul style="margin:.5rem 0 0;padding-left:1.25rem">
            <li>Contrato: <strong>{{ e($position->contract?->ativo ?? '') }}</strong> {{ e($position->contract?->tipo_opcao ?? '') }} R$ {{ money((float) ($position->contract?->preco_exercicio ?? 0)) }}</li>
            <li>Quantidade aberta: <strong>{{ (int) $position->quantidade_aberta }}</strong></li>
            <li>Preço médio: <strong>R$ {{ money((float) $position->preco_medio, 4) }}</strong></li>
        </ul>
    </div>

    <form class="form form-card" method="post" action="/posicoes/{{ (int) $position->id }}/fechar" novalidate>
        @csrf

        @if ($errors->has('_global'))
            <div class="flash flash-error">{{ $errors->first('_global') }}</div>
        @endif

        <div class="form-group">
            <label for="quantidade">Quantidade a fechar *</label>
            <input type="number" id="quantidade" name="quantidade" value="{{ old('quantidade', $oldValues['quantidade'] ?? '') }}" required>
            <small class="muted">Máximo: {{ (int) $position->quantidade_aberta }}</small>
            @if ($errors->has('quantidade'))
                <span class="field-error">{{ $errors->first('quantidade') }}</span>
            @endif
        </div>

        <div class="form-group">
            <label for="preco">Preço de venda *</label>
            <input type="number" step="0.01" id="preco" name="preco" value="{{ old('preco', $oldValues['preco'] ?? '') }}" required>
            @if ($errors->has('preco'))
                <span class="field-error">{{ $errors->first('preco') }}</span>
            @endif
        </div>

        <button type="submit" class="btn btn-primary">Fechar posição</button>
    </form>
@endsection
