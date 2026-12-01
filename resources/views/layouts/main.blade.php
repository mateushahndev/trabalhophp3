<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @php($pageTitle = $pageTitle ?? config('app.name'))
    <title>{{ e($pageTitle) }}</title>
    <link rel="stylesheet" href="/assets/css/style.css" />
</head>
<body>

<nav class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="/">Opções<span>B3</span></a>

        @php($user = auth()->user())

        @if ($user !== null)
            <div class="nav-links">
                <a href="/" class="{{ ($activeNav ?? '') === 'dashboard' ? 'active' : '' }}">Dashboard</a>
                <a href="/contratos" class="{{ ($activeNav ?? '') === 'contratos' ? 'active' : '' }}">Contratos</a>
                <a href="/posicoes" class="{{ ($activeNav ?? '') === 'posicoes' ? 'active' : '' }}">Posições</a>
                <a href="/transacoes" class="{{ ($activeNav ?? '') === 'transacoes' ? 'active' : '' }}">Transações</a>
                <a href="/mercados" class="{{ ($activeNav ?? '') === 'mercados' ? 'active' : '' }}">Mercados</a>
                <a href="/analise" class="{{ ($activeNav ?? '') === 'analise' ? 'active' : '' }}">Análise</a>
                <a href="/perfil" class="{{ ($activeNav ?? '') === 'perfil' ? 'active' : '' }}">Perfil</a>
            </div>
        @endif

        <div class="topbar-actions">
            @if ($user !== null)
                <span class="user-chip" title="{{ e($user->email) }}">{{ e($user->nome) }}</span>
                <form class="inline-form" method="post" action="/logout">
                    @csrf
                    <button type="submit" class="btn btn-ghost">Sair</button>
                </form>
            @else
                <a class="btn btn-ghost" href="/login">Entrar</a>
                <a class="btn btn-primary" href="/registro">Registrar</a>
            @endif
        </div>
    </div>
</nav>

<main class="container main">
    @include('partials.flash')
    @yield('content')
</main>

<footer class="footer">
    <div class="container">
        <p>
            Opções B3 &mdash; Projeto acadêmico -- negociação de opções sobre ações e índices.<br />
            Dados fictícios, não constituem recomendação de investimento.
        </p>
    </div>
</footer>

<script src="/assets/js/app.js"></script>
</body>
</html>
