<?php ($flash = flash('success')); ?>
<?php ($flashError = flash('error')); ?>

<?php if($flash !== null): ?>
    <div class="flash flash-success" data-autohide="8000">
        <span class="flash-icon">✓</span>
        <?php echo e($flash); ?>

    </div>
<?php endif; ?>

<?php if($flashError !== null): ?>
    <div class="flash flash-error" data-autohide="8000">
        <span class="flash-icon">✗</span>
        <?php echo e($flashError); ?>

    </div>
<?php endif; ?>
<?php /**PATH /home/mateushahn/nova/resources/views/partials/flash.blade.php ENDPATH**/ ?>