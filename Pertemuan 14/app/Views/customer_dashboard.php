<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<header class="workspace-title">
    <div><h1>Halo, <?= esc(explode(' ', session('account.name'))[0]) ?></h1><p>Pemesanan dan tiket Anda.</p></div>
    <a class="btn btn-brand" href="<?= site_url('events') ?>"><i class="bi bi-search" aria-hidden="true"></i> Cari acara</a>
</header>
<?php if ($pending): ?>
    <section class="customer-invoice" aria-label="Pemesanan menunggu pembayaran">
        <span class="soft-icon"><i class="bi bi-clock" aria-hidden="true"></i></span>
        <div><h2>Tagihan menunggu pembayaran</h2><p><?= esc($pending['event_name']) ?> · <?= esc(rp($pending['total_amount'])) ?></p></div>
        <a class="btn btn-outline" href="<?= site_url('customer/bookings/' . $pending['booking_code']) ?>">Lihat tagihan</a>
    </section>
<?php endif ?>
<div class="account-overview">
    <section class="workspace-card account-next">
        <div class="workspace-card-header"><h2>Acara berikutnya</h2><a class="text-link" href="<?= site_url('customer/tickets') ?>">Semua tiket</a></div>
        <?php if ($nextTicket): ?>
            <div class="next-ticket <?= $nextTicket['poster'] ? 'next-ticket-with-art' : '' ?>">
                <?= view('partials/date_block', ['date' => $nextTicket['event_date']]) ?>
                <div><h3><?= esc($nextTicket['event_name']) ?></h3><p><?= esc(substr($nextTicket['start_time'], 0, 5)) ?> WIB · <?= esc($nextTicket['venue']) ?></p>
                    <small><?= esc($nextTicket['attendee_name']) ?> · <?= esc($nextTicket['ticket_name']) ?></small></div>
                <a class="btn btn-brand" href="<?= site_url('customer/tickets/' . $nextTicket['ticket_code']) ?>"><i class="bi bi-qr-code" aria-hidden="true"></i> Buka e-tiket</a>
                <?php if ($nextTicket['poster']): ?><img src="<?= esc(event_poster($nextTicket), 'attr') ?>" alt="" width="360" height="220"><?php endif ?>
            </div>
        <?php else: ?>
            <div class="workspace-empty"><span class="soft-icon"><i class="bi bi-calendar2-event" aria-hidden="true"></i></span><p>Tiket acara mendatang akan muncul di sini.</p><a class="text-link" href="<?= site_url('events') ?>">Jelajahi acara</a></div>
        <?php endif ?>
    </section>
    <section class="workspace-card">
        <div class="workspace-card-header"><h2>Status pemesanan</h2></div>
        <dl class="customer-totals">
            <div><dt>Semua pemesanan</dt><dd><?= esc(array_sum($orderCounts)) ?></dd></div>
            <div><dt>Lunas</dt><dd><?= esc((int) ($orderCounts['paid'] ?? 0)) ?></dd></div>
            <div><dt>Menunggu pembayaran</dt><dd><?= esc((int) ($orderCounts['pending'] ?? 0)) ?></dd></div>
        </dl>
    </section>
</div>
<section class="workspace-card mt-4">
    <div class="workspace-card-header"><h2>Pemesanan terbaru</h2><a class="text-link" href="<?= site_url('customer/bookings') ?>">Lihat semua</a></div>
    <?= view('partials/customer_orders', ['orders' => $orders]) ?>
</section>
<?= $this->endSection() ?>
