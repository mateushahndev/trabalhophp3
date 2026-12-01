<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <?php ($pageTitle = $pageTitle ?? config('app.name')); ?>
    <title><?php echo e(e($pageTitle)); ?></title>
    <link rel="stylesheet" href="/assets/css/style.css" />
</head>
<body>

<nav class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="/">Opções<span>B3</span></a>

        <?php ($user = auth()->user()); ?>

        <?php if($user !== null): ?>
            <div class="nav-links">
                <a href="/" class="<?php echo e(($activeNav ?? '') === 'dashboard' ? 'active' : ''); ?>">Dashboard</a>
                <a href="/contratos" class="<?php echo e(($activeNav ?? '') === 'contratos' ? 'active' : ''); ?>">Contratos</a>
                <a href="/posicoes" class="<?php echo e(($activeNav ?? '') === 'posicoes' ? 'active' : ''); ?>">Posições</a>
                <a href="/transacoes" class="<?php echo e(($activeNav ?? '') === 'transacoes' ? 'active' : ''); ?>">Transações</a>
                <a href="/mercados" class="<?php echo e(($activeNav ?? '') === 'mercados' ? 'active' : ''); ?>">Mercados</a>
                <a href="/analise" class="<?php echo e(($activeNav ?? '') === 'analise' ? 'active' : ''); ?>">Análise</a>
                <a href="/perfil" class="<?php echo e(($activeNav ?? '') === 'perfil' ? 'active' : ''); ?>">Perfil</a>
            </div>
        <?php endif; ?>

        <div class="topbar-actions">
            <?php if($user !== null): ?>
                <span class="user-chip" title="<?php echo e(e($user->email)); ?>"><?php echo e(e($user->nome)); ?></span>
                <form class="inline-form" method="post" action="/logout">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn btn-ghost">Sair</button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost" href="/login">Entrar</a>
                <a class="btn btn-primary" href="/registro">Registrar</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container main">
    <?php echo $__env->make('partials.flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->yieldContent('content'); ?>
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
<?php /**PATH /home/mateushahn/nova/resources/views/layouts/main.blade.php ENDPATH**/ ?>