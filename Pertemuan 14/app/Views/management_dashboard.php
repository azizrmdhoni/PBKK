<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php $organizer = $role === 'organizer'; ?>
<header class="workspace-title">
    <div><h1><?= $organizer ? 'Acara saya' : 'Ringkasan operasional' ?></h1>
        <p><?= $organizer ? 'Jadwal, penjualan, dan kapasitas acara Anda.' : 'Pemesanan, pembayaran, dan kehadiran lintas acara.' ?></p></div>
    <a class="btn btn-brand" href="<?= site_url($role . '/events/new') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Buat acara</a>
</header>
<div class="overview-metrics">
    <?php foreach ([
        ['wallet2', 'Pendapatan', rp((int) $revenue), $role . '/reports'],
        ['ticket-perforated', 'Tiket terjual', number_format((int) $stock['sold'], 0, ',', '.'), $role . '/tickets'],
        ['calendar3', 'Total acara', number_format($events, 0, ',', '.'), $role . '/events'],
        ['person-check', 'Check-in', number_format($admitted, 0, ',', '.'), $role . '/check-in'],
    ] as [$icon, $label, $value, $link]): ?>
        <a class="overview-metric" href="<?= site_url($link) ?>">
            <span class="soft-icon"><i class="bi bi-<?= esc($icon) ?>" aria-hidden="true"></i></span>
            <span><?= esc($label) ?></span><strong><?= esc($value) ?></strong>
        </a>
    <?php endforeach ?>
</div>
<div class="operations-grid">
    <section class="workspace-card sales-card">
        <div class="workspace-card-header">
            <div><h2>Penjualan tiket</h2><p>7 hari terakhir</p></div>
            <a class="text-link" href="<?= site_url($role . '/reports') ?>">Lihat laporan</a>
        </div>
        <div class="sales-total"><strong><?= esc(rp(array_sum($series))) ?></strong><span><?= esc(id_date(array_key_first($series))) ?> – <?= esc(id_date(array_key_last($series))) ?></span></div>
        <div class="chart-area">
            <canvas data-sales-chart data-labels="<?= esc(json_encode(array_map('id_date', array_keys($series))), 'attr') ?>" data-values="<?= esc(json_encode(array_values($series)), 'attr') ?>" aria-label="Grafik pendapatan 7 hari" role="img"></canvas>
        </div>
        <details class="chart-details"><summary>Lihat angka per hari</summary><dl class="price-list">
            <?php foreach ($series as $day => $amount): ?><div><dt><?= esc(id_date($day)) ?></dt><dd><?= esc(rp($amount)) ?></dd></div><?php endforeach ?>
        </dl></details>
    </section>
    <section class="workspace-card">
        <?php if ($organizer): ?>
            <div class="workspace-card-header"><h2>Jadwal terdekat</h2><a class="text-link" href="<?= site_url($role . '/events') ?>">Semua acara</a></div>
            <?= view('partials/upcoming_list', compact('upcoming', 'role')) ?>
        <?php else: ?>
            <div class="workspace-card-header"><h2>Antrean transaksi</h2></div>
            <nav class="operations-queue" aria-label="Antrean transaksi">
                <a href="<?= site_url($role . '/bookings') ?>"><span class="soft-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span><span>Pemesanan menunggu</span><strong><?= esc($pending) ?></strong><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                <a href="<?= site_url($role . '/payments') ?>"><span class="soft-icon <?= $reviews ? 'soft-icon-warning' : '' ?>"><i class="bi bi-exclamation-circle" aria-hidden="true"></i></span><span>Pembayaran perlu ditinjau</span><strong><?= esc($reviews) ?></strong><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            </nav>
            <div class="workspace-card-header workspace-card-divider"><h3>Jadwal terdekat</h3><a class="text-link" href="<?= site_url($role . '/events') ?>">Semua acara</a></div>
            <?= view('partials/upcoming_list', ['upcoming' => array_slice($upcoming, 0, 2), 'role' => $role]) ?>
        <?php endif ?>
    </section>
</div>
<div class="operations-grid">
    <section class="workspace-card">
        <div class="workspace-card-header"><h2>Transaksi terbaru</h2><a class="text-link" href="<?= site_url($role . '/bookings') ?>">Lihat transaksi</a></div>
        <?php if (!$recent): ?>
            <div class="workspace-empty"><span class="soft-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span><p>Belum ada transaksi.</p></div>
        <?php else: ?>
            <div class="table-responsive workspace-table"><table class="table tiketin-table"><thead><tr><th>Acara / pemesan</th><th>Total</th><th>Status</th></tr></thead>
                <tbody><?php foreach ($recent as $row): ?><tr><td><strong><?= esc($row['event_name']) ?></strong><small><?= esc($row['buyer']) ?> · <span class="code"><?= esc($row['booking_code']) ?></span></small></td>
                    <td><?= esc(rp($row['total_amount'])) ?></td><td><?= view('partials/status', ['state' => $row['status']]) ?></td></tr><?php endforeach ?></tbody>
            </table></div>
        <?php endif ?>
    </section>
    <section class="workspace-card stock-card">
        <div class="workspace-card-header"><div><h2>Kapasitas acara</h2><p>Tiket terjual dari total kuota</p></div></div>
        <?php if (!$popular): ?><div class="workspace-empty"><p>Belum ada kuota untuk acara mendatang.</p></div><?php endif ?>
        <?php foreach ($popular as $item): ?>
            <div class="stock-item"><div><a href="<?= site_url($role . '/events/' . $item['id']) ?>"><?= esc($item['event_name']) ?></a><span><?= esc($item['sold']) ?> / <?= esc($item['capacity']) ?></span></div>
                <progress value="<?= esc($item['sold']) ?>" max="<?= esc(max(1, (int) $item['capacity'])) ?>" aria-label="<?= esc($item['event_name'], 'attr') ?>"></progress></div>
        <?php endforeach ?>
    </section>
</div>
<script defer src="<?= base_url('assets/vendor/chart.umd.min.js') ?>"></script>
<?= $this->endSection() ?>
