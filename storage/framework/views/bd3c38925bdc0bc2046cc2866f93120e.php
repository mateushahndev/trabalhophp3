<?php $__env->startSection('content'); ?>
    <div class="page-header">
        <h1>Perfil</h1>
    </div>

    <form class="form form-card" method="post" action="/perfil" novalidate>
        <?php echo csrf_field(); ?>

        <?php if($errors->has('_global')): ?>
            <div class="flash flash-error"><?php echo e($errors->first('_global')); ?></div>
        <?php endif; ?>

        <div class="form-group">
            <label for="nome">Nome completo *</label>
            <input type="text" id="nome" name="nome" value="<?php echo e(old('nome', $user->nome)); ?>" maxlength="120" required>
            <?php if($errors->has('nome')): ?>
                <span class="field-error"><?php echo e($errors->first('nome')); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">E-mail *</label>
            <input type="email" id="email" name="email" value="<?php echo e(old('email', $user->email)); ?>" maxlength="160" required>
            <?php if($errors->has('email')): ?>
                <span class="field-error"><?php echo e($errors->first('email')); ?></span>
            <?php endif; ?>
        </div>

        <hr style="margin:2rem 0">

        <div class="form-group">
            <label for="senha">Nova senha <small>(deixe em branco pra não alterar)</small></label>
            <input type="password" id="senha" name="senha">
            <?php if($errors->has('senha')): ?>
                <span class="field-error"><?php echo e($errors->first('senha')); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="senha_confirmacao">Confirmar nova senha</label>
            <input type="password" id="senha_confirmacao" name="senha_confirmacao">
            <?php if($errors->has('senha_confirmacao')): ?>
                <span class="field-error"><?php echo e($errors->first('senha_confirmacao')); ?></span>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary">Salvar</button>
    </form>

    <p style="margin-top:2rem">Conta criada em <?php echo e(br_date($user->criado_em, false)); ?>.</p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.main', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/mateushahn/nova/resources/views/profile/form.blade.php ENDPATH**/ ?>