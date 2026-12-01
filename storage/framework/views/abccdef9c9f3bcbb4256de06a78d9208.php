<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h1>Dashboard</h1>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-label">Posições abertas</span>
            <span class="stat-value"><?php echo e($stats['positions']); ?></span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Quantia investida</span>
            <span class="stat-value">R$ <?php echo e(money($stats['invested'])); ?></span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Resultado não realizado</span>
            <span class="stat-value <?php echo e($stats['pnl'] >= 0 ? 'text-up' : 'text-down'); ?>">
                <?php echo e($stats['pnl'] >= 0 ? '+' : '-'); ?>R$ <?php echo e(money(abs($stats['pnl']))); ?>

            </span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Transações registradas</span>
            <span class="stat-value"><?php echo e($stats['trades']); ?></span>
        </div>
    </div>

    <section class="panel">
        <div class="panel-header">
            <h2>Posições ativas</h2>
            <a class="btn btn-primary btn-sm" href="/posicoes/novo">+ Nova posição</a>
        </div>

        <?php if($positions === []): ?>
            <p class="empty">Nenhuma posição aberta. <a href="/posicoes/novo">Abra uma nova posição</a>.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Contrato</th>
                            <th>Tipo</th>
                            <th class="num">Strike</th>
                            <th>Vencimento</th>
                            <th class="num">Qtd. aberta</th>
                            <th class="num">Preço médio</th>
                            <th class="num">Mercado</th>
                            <th class="num">Resultado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $positions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php ($pnl = $p->unrealizedPnl()); ?>
                            <tr>
                                <td><strong><?php echo e(e($p->contract?->ativo ?? '')); ?></strong></td>
                                <td>
                                    <span class="badge badge-<?php echo e(strtolower((string) ($p->contract?->tipo_opcao ?? ''))); ?>">
                                        <?php echo e(e($p->contract?->tipo_opcao ?? '')); ?>

                                    </span>
                                </td>
                                <td class="num">R$ <?php echo e(money((float) ($p->contract?->preco_exercicio ?? 0))); ?></td>
                                <td><?php echo e(br_date($p->contract?->data_vencto)); ?></td>
                                <td class="num"><?php echo e((int) $p->quantidade_aberta); ?></td>
                                <td class="num">R$ <?php echo e(money((float) $p->preco_medio, 4)); ?></td>
                                <td class="num">R$ <?php echo e(money($p->marketPrice(), 4)); ?></td>
                                <td class="num <?php echo e(($pnl ?? 0) >= 0 ? 'text-up' : 'text-down'); ?>">
                                    <?php if($pnl !== null): ?>
                                        <?php echo e($pnl >= 0 ? '+' : '-'); ?>R$ <?php echo e(money(abs($pnl))); ?>

                                    <?php else: ?>
                                        &mdash;
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-header">
            <h2>Transações recentes</h2>
            <a class="btn btn-ghost btn-sm" href="/transacoes">Ver todas</a>
        </div>

        <?php if($transactions === []): ?>
            <p class="empty">Nenhuma transação registrada ainda. <a href="/transacoes/novo">Registrar uma transação</a>.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Data/hora</th>
                            <th>Operação</th>
                            <th>Contrato</th>
                            <th class="num">Qtd.</th>
                            <th class="num">Preço</th>
                            <th class="num">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__currentLoopData = $transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><?php echo e(br_date($t->data_transacao)); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo e(strtolower((string) $t->operacao)); ?>">
                                        <?php echo e(e($t->operacao)); ?>

                                    </span>
                                </td>
                                <td>
                                    <?php echo e(e($t->contract?->ativo ?? '')); ?>

                                    <span class="muted">(<?php echo e(e($t->contract?->tipo_opcao ?? '')); ?>)</span>
                                </td>
                                <td class="num"><?php echo e((int) $t->quantidade); ?></td>
                                <td class="num">R$ <?php echo e(money((float) $t->preco, 4)); ?></td>
                                <td class="num">R$ <?php echo e(money($t->totalValue())); ?></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/mateushahn/nova/resources/views/dashboard/index.blade.php ENDPATH**/ ?>