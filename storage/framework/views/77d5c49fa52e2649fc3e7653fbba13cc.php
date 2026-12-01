<?php ($pagination = $pagination ?? null); ?>
<?php ($labels = ($pagination['labels'] ?? null) ?: ['item', 'itens']); ?>

<?php if($pagination !== null): ?>
    <nav class="pager" aria-label="Paginação">
        <?php if((int) $pagination['page'] > 1): ?>
            <a class="btn btn-ghost btn-sm" href="<?php echo e(request()->fullUrlWithQuery(['page' => (int) $pagination['page'] - 1])); ?>">&laquo; Anterior</a>
        <?php endif; ?>

        <?php for($i = 1; $i <= (int) $pagination['pages']; $i++): ?>
            <?php if($i === (int) $pagination['page']): ?>
                <span class="btn btn-primary btn-sm"><?php echo e($i); ?></span>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?php echo e(request()->fullUrlWithQuery(['page' => $i])); ?>"><?php echo e($i); ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if((int) $pagination['page'] < (int) $pagination['pages']): ?>
            <a class="btn btn-ghost btn-sm" href="<?php echo e(request()->fullUrlWithQuery(['page' => (int) $pagination['page'] + 1])); ?>">Próxima &raquo;</a>
        <?php endif; ?>

        <span class="pager-info muted">
            Página <?php echo e((int) $pagination['page']); ?> de <?php echo e((int) $pagination['pages']); ?>

            — <?php echo e((int) $pagination['total']); ?> <?php echo e((int) $pagination['total'] === 1 ? $labels[0] : $labels[1]); ?>

        </span>
    </nav>
<?php endif; ?>
<?php /**PATH /home/mateushahn/nova/resources/views/partials/pager.blade.php ENDPATH**/ ?>