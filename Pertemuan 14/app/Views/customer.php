<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<header class="workspace-title">
    <div><h1><?= esc($title) ?></h1></div>
    <a class="btn btn-brand" href="<?= site_url('events') ?>"><i class="bi bi-search" aria-hidden="true"></i> Cari acara</a>
</header>
<?php if ($mode === 'orders'): ?>
    <section class="workspace-card" aria-label="Riwayat pemesanan"><?= view('partials/customer_orders', ['orders' => $orders]) ?></section>
    <?php if (isset($pager)): ?><div class="page-links"><?= $pager->links() ?></div><?php endif ?>
<?php elseif ($tickets): ?>
    <div class="account-ticket-grid"><?php foreach ($tickets as $ticket): ?><?= view('partials/customer_ticket_card', compact('ticket')) ?><?php endforeach ?></div>
<?php else: ?>
    <div class="workspace-card workspace-empty"><span class="soft-icon"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span><p>Belum ada e-tiket.</p><a class="text-link" href="<?= site_url('customer/bookings') ?>">Lihat pemesanan</a></div>
<?php endif ?>
<?= $this->endSection() ?>
