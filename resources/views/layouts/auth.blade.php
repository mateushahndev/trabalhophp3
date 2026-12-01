<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $pageTitle ?? config('app.name') }}</title>
    <link rel="stylesheet" href="/assets/css/style.css" />
</head>
<body class="auth-body">
    <div class="auth-card">
        <a class="brand auth-brand" href="/">Opções<span>B3</span></a>
        @include('partials.flash')
        @yield('content')
    </div>
</body>
</html>