<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php $next = $next ?? '';
$description = ['login' => 'Akses pemesanan dan e-tiket Anda.', 'register' => 'Gunakan email aktif untuk menerima e-tiket.',
    'forgot' => 'Kami akan mengirim tautan reset ke email akun Anda.', 'reset' => 'Masukkan kata sandi baru untuk akun Anda.'];
?>
<div class="account-layout">
    <div class="account-image" aria-hidden="true"><img src="<?= base_url('assets/images/hero.webp') ?>" alt=""></div>
    <section class="account-surface">
        <h1><?= esc($title) ?></h1><p class="text-muted"><?= esc($description[$mode]) ?></p>
        <form method="post" action="<?= site_url('auth/' . $mode) ?>" class="stack-form">
            <?= csrf_field() ?>
            <?php if ($next !== ''): ?><input type="hidden" name="next" value="<?= esc($next, 'attr') ?>"><?php endif ?>
            <?php if ($mode === 'register'): ?>
                <label>Nama lengkap<input class="form-control" name="name" autocomplete="name" minlength="2" maxlength="120" value="<?= old('name') ?>" required></label>
            <?php endif ?>
            <?php if ($mode !== 'reset'): ?>
                <label>Email<input class="form-control" name="email" type="email" autocomplete="email" maxlength="190" value="<?= old('email') ?>" required></label>
            <?php else: ?><input type="hidden" name="token" value="<?= esc($token, 'attr') ?>"><?php endif ?>
            <?php if ($mode !== 'forgot'): ?>
                <label>Kata sandi<div class="password-field"><input class="form-control" name="password" type="password" autocomplete="<?= $mode === 'login' ? 'current-password' : 'new-password' ?>" maxlength="72" <?= $mode !== 'login' ? 'minlength="10"' : '' ?> required><button type="button" class="icon-btn" data-password aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button></div></label>
            <?php endif ?>
            <?php if ($mode === 'reset'): ?><label>Ulangi kata sandi<input class="form-control" name="confirmation" type="password" minlength="10" maxlength="72" autocomplete="new-password" required></label><?php endif ?>
            <?php if ($mode === 'login'): ?><a class="text-link form-link" href="<?= site_url('forgot-password') ?>">Lupa kata sandi?</a><?php endif ?>
            <button class="btn btn-brand" type="submit"><?= esc($mode === 'forgot' ? 'Kirim tautan reset' : $title) ?></button>
        </form>
        <p class="account-help">
            <?php if ($mode === 'login'): ?>Belum punya akun? <a href="<?= site_url('register' . ($next ? '?next=' . rawurlencode($next) : '')) ?>">Daftar</a>
            <?php elseif ($mode === 'register'): ?>Sudah punya akun? <a href="<?= site_url('login' . ($next ? '?next=' . rawurlencode($next) : '')) ?>">Masuk</a>
            <?php else: ?><a href="<?= site_url('login') ?>">Kembali ke halaman masuk</a><?php endif ?>
        </p>
        <?php if ($mode === 'login' && ENVIRONMENT !== 'production' && filter_var(env('tiketin.demo', false), FILTER_VALIDATE_BOOL)): ?>
            <details class="demo-accounts"><summary>Akun demo</summary>
                <p>Kata sandi semua akun <code>TiketinDemo!26</code></p>
                <?php foreach (['customer', 'admin', 'organizer', 'officer'] as $demo): ?>
                    <button type="button" class="btn btn-outline btn-sm mb-1" data-demo-account="<?= esc($demo) ?>"><?= esc(role_label($demo)) ?></button>
                <?php endforeach ?>
            </details>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>
