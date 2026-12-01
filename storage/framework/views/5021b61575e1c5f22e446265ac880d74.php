<?php ($underlyings = $underlyings ?? []); ?>

<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h1>Mercados & Estatísticas</h1>
        <?php if($online): ?>
            <span class="badge badge-aberta">Conectado</span>
            <small class="muted">RF: <?php echo e($rfr_label); ?> (<?php echo e(round((float) $rfr * 100, 4)); ?>%)</small>
        <?php else: ?>
            <span class="badge badge-fechada">Offline</span>
            <small class="muted">&mdash;</small>
        <?php endif; ?>
    </div>

    <?php if(!$online): ?>
        <section class="panel">
            <p class="empty">Sem conexão com o Yahoo Finance. As estatísticas de mercado só aparecem online.</p>
        </section>
    <?php else: ?>
        <?php $__currentLoopData = $underlyings; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php ($hasStats = $u['stats'] !== null); ?>

            <section class="panel">
                <div class="panel-header">
                    <h2><?php echo e($u['ativo']); ?> <small class="muted">(<?php echo e($u['symbol']); ?>)</small></h2>
                    <?php if($u['spot'] !== null): ?>
                        <span>Spot: R$ <?php echo e(money((float) $u['spot'], 4)); ?></span>
                    <?php endif; ?>
                </div>

                <?php if(!$hasStats): ?>
                    <p class="empty">Histórico insuficiente para estatísticas.</p>
                <?php else: ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <span class="stat-label">Retorno anualizado</span>
                            <span class="stat-value"><?php echo e(round((float) $u['stats']['annualized_return'] * 100, 2)); ?>%</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Volatilidade anualizada</span>
                            <span class="stat-value"><?php echo e(round((float) $u['stats']['volatility'] * 100, 2)); ?>%</span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Sharpe</span>
                            <span class="stat-value"><?php echo e(round((float) $u['stats']['sharpe'], 3)); ?></span>
                        </div>
                        <div class="stat-card">
                            <span class="stat-label">Sortino</span>
                            <span class="stat-value"><?php echo e(round((float) $u['stats']['sortino'], 3)); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if($u['closes'] !== []): ?>
                    <canvas class="price-chart" width="600" height="250" data-closes="<?php echo e(e(json_encode($u['closes'], JSON_THROW_ON_ERROR))); ?>"></canvas>
                <?php endif; ?>
            </section>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <?php echo $__env->make('partials.pager', ['pagination' => $pagination ?? null], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/mateushahn/nova/resources/views/markets/index.blade.php ENDPATH**/ ?>