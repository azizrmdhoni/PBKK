<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<div class="section-head"><div><h1>Profil saya</h1><p>Kelola informasi kontak dan kata sandi.</p></div>
    <a class="btn btn-outline" href="<?= site_url(session('account.role') . '/dashboard') ?>">Dashboard</a>
</div>
<div class="profile-grid">
    <section class="card-surface surface-pad"><h2>Informasi akun</h2>
        <form action="<?= site_url('profile') ?>" method="post" class="stack-form">
            <?= csrf_field() ?>
            <label>Nama lengkap<input class="form-control" name="name" maxlength="120" autocomplete="name" value="<?= esc($user['name'], 'attr') ?>" required></label>
            <label>Email<input class="form-control" value="<?= esc($user['email'], 'attr') ?>" readonly></label>
            <label>Nomor telepon<input class="form-control" name="phone" type="tel" maxlength="32" autocomplete="tel" value="<?= esc($user['phone'] ?? '', 'attr') ?>"></label>
            <fieldset class="profile-password"><legend>Ubah kata sandi</legend>
                <label>Kata sandi sekarang<input class="form-control" name="current_password" type="password" autocomplete="current-password"></label>
                <label>Kata sandi baru<input class="form-control" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password"></label>
            </fieldset>
            <button type="submit" class="btn btn-brand">Simpan profil</button>
        </form>
    </section>
    <section class="card-surface surface-pad"><h2>Aktivitas terakhir</h2>
        <?php if (!$logs): ?><p>Belum ada aktivitas.</p><?php endif ?>
        <ul class="activity-list"><?php foreach ($logs as $log): ?><li><strong><?= esc($log['description']) ?></strong><small><?= esc(id_date($log['created_at'])) ?> · <?= esc(substr($log['created_at'], 11, 5)) ?> WIB</small></li><?php endforeach ?></ul>
    </section>
</div>
<?= $this->endSection() ?>
