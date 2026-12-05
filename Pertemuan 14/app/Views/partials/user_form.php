<?php $path = 'admin/users' . (isset($user['id']) ? '/' . $user['id'] : ''); ?>
<form class="management-form" action="<?= site_url($path) ?>" method="post">
    <?= csrf_field() ?>
    <label>Nama<input class="form-control" name="name" value="<?= esc($user['name'] ?? '', 'attr') ?>" minlength="2" maxlength="120" required></label>
    <label>Email<input class="form-control" name="email" type="email" value="<?= esc($user['email'] ?? '', 'attr') ?>" maxlength="190" required></label>
    <label>Telepon<input class="form-control" name="phone" type="tel" value="<?= esc($user['phone'] ?? '', 'attr') ?>" maxlength="32"></label>
    <label>Role<select class="form-select" name="role_id" required>
        <?php foreach ($roles as $item): ?><option value="<?= esc($item['id']) ?>" <?= $item['role_name'] === ($user['role'] ?? 'customer') ? 'selected' : '' ?>><?= esc(role_label($item['role_name'])) ?></option><?php endforeach ?>
    </select></label>
    <label>Status<select class="form-select" name="status"><option value="active">Aktif</option><option value="inactive" <?= ($user['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></label>
    <label><?= isset($user['id']) ? 'Kata sandi baru (opsional)' : 'Kata sandi' ?><input class="form-control" type="password" name="password" autocomplete="new-password" minlength="10" maxlength="72" <?= isset($user['id']) ? '' : 'required' ?>></label>
    <div class="field-actions"><button type="submit" class="btn btn-brand">Simpan pengguna</button></div>
</form>
