<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php
$account = session('account') ?? [];
$now = date('Y-m-d H:i:s');
$canBook = ($account['role'] ?? '') === 'customer';
?>
<nav class="crumb" aria-label="Breadcrumb"><a href="<?= site_url('events') ?>">Jelajahi acara</a><span aria-hidden="true">/</span><span><?= esc($event['event_name']) ?></span></nav>
<div class="detail-layout">
    <div>
        <img class="detail-image" src="<?= esc(event_poster($event), 'attr') ?>" alt="" width="1600" height="900">
        <div class="event-text">
            <span class="frame-tag"><?= esc($event['category_name']) ?></span>
            <h1><?= esc($event['event_name']) ?></h1>
            <p class="organizer-name">Diselenggarakan oleh <strong><?= esc($event['organizer']) ?></strong></p>
            <div class="event-facts">
                <div><i class="bi bi-calendar-event" aria-hidden="true"></i><span><strong><?= esc(id_date($event['event_date'], true)) ?></strong><small><?= esc(substr($event['start_time'], 0, 5)) ?>–<?= esc(substr($event['end_time'], 0, 5)) ?> WIB</small></span></div>
                <div><i class="bi bi-geo-alt" aria-hidden="true"></i><span><strong><?= esc($event['venue']) ?></strong><small><?= esc($event['address']) ?></small></span></div>
            </div>
            <h2>Tentang acara</h2>
            <p class="event-description"><?= nl2br(esc($event['description'])) ?></p>
        </div>
    </div>
    <aside class="card-surface buying-card">
        <h2>Pilih tiket</h2>
        <?php if (!$tickets): ?><p class="text-muted mb-0">Belum ada tipe tiket untuk acara ini.</p><?php endif ?>
        <?php foreach ($tickets as $ticket):
            $available = max(0, $ticket['quota'] - $ticket['sold_qty'] - $ticket['reserved_qty']);
            $open = $now >= $ticket['sale_start'] && $now < $ticket['sale_end'] && $now < $event['event_date'] . ' ' . $event['start_time'];
        ?>
        <article class="tier">
            <div class="tier-top"><strong><?= esc($ticket['ticket_name']) ?></strong><strong><?= $ticket['price'] == 0 ? 'Gratis' : esc(rp($ticket['price'])) ?></strong></div>
            <div class="tier-meta"><?= !$open ? ($now < $ticket['sale_start'] ? 'Penjualan belum dibuka' : 'Penjualan ditutup') : ($available ? esc($available) . ' tiket tersedia' : 'Tiket habis') ?></div>
            <?php if ($open && $available && $canBook): ?>
            <a class="btn btn-brand w-100 mt-3" href="<?= site_url('customer/checkout/' . $ticket['id']) ?>">Pilih tiket <?= esc($ticket['ticket_name']) ?></a>
            <?php endif ?>
        </article>
        <?php endforeach ?>
        <?php if (!$account && $tickets): ?>
            <a class="btn btn-brand w-100 mt-3" href="<?= site_url('login?next=' . rawurlencode('events/' . $event['slug'])) ?>">Masuk untuk pesan tiket</a>
        <?php endif ?>
    </aside>
</div>
<?= $this->endSection() ?>
