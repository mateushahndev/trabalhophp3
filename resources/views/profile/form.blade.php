@extends('layouts.main')

@section('content')
    <div class="page-header">
        <h1>Perfil</h1>
    </div>

    <form class="form form-card" method="post" action="/perfil" novalidate>
        @csrf

        @if ($errors->has('_global'))
            <div class="flash flash-error">{{ $errors->first('_global') }}</div>
        @endif

        <div class="form-group">
            <label for="nome">Nome completo *</label>
            <input type="text" id="nome" name="nome" value="{{ old('nome', $user->nome) }}" maxlength="120" required>
            @if ($errors->has('nome'))
                <span class="field-error">{{ $errors->first('nome') }}</span>
            @endif
        </div>

        <div class="form-group">
            <label for="email">E-mail *</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="160" required>
            @if ($errors->has('email'))
                <span class="field-error">{{ $errors->first('email') }}</span>
            @endif
        </div>

        <hr style="margin:2rem 0">

        <div class="form-group">
            <label for="senha">Nova senha <small>(deixe em branco pra não alterar)</small></label>
            <input type="password" id="senha" name="senha">
            @if ($errors->has('senha'))
                <span class="field-error">{{ $errors->first('senha') }}</span>
            @endif
        </div>

        <div class="form-group">
            <label for="senha_confirmacao">Confirmar nova senha</label>
            <input type="password" id="senha_confirmacao" name="senha_confirmacao">
            @if ($errors->has('senha_confirmacao'))
                <span class="field-error">{{ $errors->first('senha_confirmacao') }}</span>
            @endif
        </div>

        <button type="submit" class="btn btn-primary">Salvar</button>
    </form>

    <p style="margin-top:2rem">Conta criada em {{ br_date($user->criado_em, false) }}.</p>
@endsection
