<?php
helper(['tiketin', 'url', 'form']);
$account = session('account') ?? [];
$path = trim(uri_string(), '/');
$showPanel = $panel ?? false;
$slug = $role ?? ($account['role'] ?? '');
$navigation = match ($slug) {
    'officer' => [['check-in', 'qr-code-scan', 'Check-in']],
    'customer' => [['dashboard', 'grid-1x2', 'Ringkasan'], ['bookings', 'receipt', 'Pemesanan'], ['tickets', 'ticket-perforated', 'E-tiket']],
    default => [['dashboard', 'grid-1x2', 'Ringkasan'], ['events', 'calendar-event', 'Acara'], ['bookings', 'receipt', 'Pemesanan'],
        ['payments', 'wallet2', 'Pembayaran'], ['tickets', 'ticket-perforated', 'E-tiket'],
        ['check-in', 'qr-code-scan', 'Check-in'], ['reports', 'bar-chart-line', 'Laporan']],
};
if ($slug === 'admin') {
    $navigation[] = ['users', 'people', 'Pengguna'];
    $navigation[] = ['categories', 'tags', 'Kategori'];
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Temukan acara, pesan tiket, dan simpan e-tiket Anda di Tiketin.">
    <meta name="theme-color" content="#123b72">
    <title><?= esc($title ?? 'Tiketin') ?> · Tiketin</title>
    <link rel="icon" href="<?= base_url('assets/mark.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons.min.css') ?>">
    <?php if ($showPanel): ?><link rel="stylesheet" href="<?= base_url('assets/vendor/datatables.min.css') ?>"><?php endif ?>
    <link rel="stylesheet" href="<?= base_url('assets/site.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/interface.css') ?>">
    <script defer src="<?= base_url('assets/site.js') ?>"></script>
</head>
<body class="<?= $showPanel ? 'panel-body' : 'public-body' ?>">
<a class="skip-link" href="#content">Langsung ke konten</a>
<?php if ($showPanel): ?>
<div class="management">
    <aside class="sidebar" id="panel-nav">
        <?= view('partials/brand') ?>
        <div class="sidebar-label"><?= esc(role_label($slug)) ?></div>
        <nav aria-label="Menu pengelolaan">
            <?php foreach ($navigation as [$key, $icon, $label]): ?>
                <?php $current = $path === "$slug/$key" || str_starts_with($path, "$slug/$key/"); ?>
                <a class="<?= $current ? 'current' : '' ?>" <?= $current ? 'aria-current="page"' : '' ?> href="<?= site_url($slug . '/' . $key) ?>">
                    <i class="bi bi-<?= esc($icon) ?>" aria-hidden="true"></i> <?= esc($label) ?>
                </a>
            <?php endforeach ?>
        </nav>
        <div class="sidebar-bottom">
            <a href="<?= site_url('events') ?>"><i class="bi bi-window" aria-hidden="true"></i> Lihat katalog</a>
            <a class="<?= $path === 'profile' ? 'current' : '' ?>" href="<?= site_url('profile') ?>"><i class="bi bi-person-circle" aria-hidden="true"></i> Profil akun</a>
            <form action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?>
                <button type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar</button>
            </form>
        </div>
    </aside>
    <div class="work-area">
        <header class="work-header">
            <button class="btn icon-btn sidebar-toggle" type="button" aria-controls="panel-nav" aria-expanded="false" data-sidebar><i class="bi bi-list"></i><span class="visually-hidden">Menu</span></button>
            <span class="work-context"><?= esc($title ?? 'Tiketin') ?></span>
            <a class="user-chip" href="<?= site_url('profile') ?>"><span class="avatar" aria-hidden="true"><?= esc(mb_strtoupper(mb_substr($account['name'] ?? 'T', 0, 1))) ?></span><span><?= esc($account['name'] ?? '') ?></span></a>
        </header>
        <main id="content" class="work-content">
            <?= view('partials/flash') ?>
            <?= $this->renderSection('content') ?>
        </main>
    </div>
</div>
<?php else: ?>
<header class="site-header">
    <div class="frame header-inner">
        <?= view('partials/brand') ?>
        <nav class="primary-nav" aria-label="Navigasi utama">
            <a class="<?= str_starts_with($path, 'events') || $path === '' ? 'nav-current' : '' ?>" href="<?= site_url('events') ?>">Jelajahi acara</a>
            <a class="<?= str_starts_with($path, 'customer/') ? 'nav-current' : '' ?>" href="<?= site_url(($account['role'] ?? '') === 'customer' ? 'customer/tickets' : 'login') ?>">Tiket saya</a>
        </nav>
        <div class="header-actions">
            <?php if ($account): ?>
                <a class="btn btn-outline" href="<?= site_url($account['role'] . '/dashboard') ?>"><i class="bi bi-person-circle" aria-hidden="true"></i> <span>Akun saya</span></a>
            <?php else: ?>
                <a class="login-link" href="<?= site_url('login') ?>">Masuk</a>
                <a class="btn btn-brand header-register" href="<?= site_url('register') ?>">Daftar</a>
            <?php endif ?>
        </div>
    </div>
</header>
<main id="content" class="frame page-space">
    <?= view('partials/flash') ?>
    <?= $this->renderSection('content') ?>
</main>
<footer class="site-footer">
    <div class="frame footer-inner">
        <?= view('partials/brand') ?>
        <nav aria-label="Tautan footer"><a href="<?= site_url('events') ?>">Jelajahi acara</a><a href="<?= site_url($account ? $account['role'] . '/dashboard' : 'login') ?>">Akun saya</a></nav>
        <span>© <?= date('Y') ?> Tiketin</span>
    </div>
</footer>
<?php endif ?>
</body>
</html>
