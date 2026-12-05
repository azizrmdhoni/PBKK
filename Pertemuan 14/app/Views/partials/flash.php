<?php foreach (['success' => ['check-circle-fill', 'success'], 'notice' => ['info-circle', 'info'], 'error' => ['exclamation-circle-fill', 'danger']] as $key => [$icon, $color]): ?>
    <?php if ($message = session()->getFlashdata($key)): ?>
        <div class="alert alert-<?= esc($color) ?> flash" role="<?= $key === 'error' ? 'alert' : 'status' ?>"><i class="bi bi-<?= esc($icon) ?>" aria-hidden="true"></i><span><?= esc($message) ?></span></div>
    <?php endif ?>
<?php endforeach ?>
