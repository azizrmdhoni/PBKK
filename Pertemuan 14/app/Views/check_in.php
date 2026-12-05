<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<header class="workspace-title"><div><h1>Check-in tiket</h1><p>Pilih acara dan periksa tiket di pintu masuk.</p></div></header>
<?php if (!$events): ?>
    <div class="workspace-card workspace-empty"><span class="soft-icon"><i class="bi bi-calendar2-x" aria-hidden="true"></i></span><p>Belum ada acara untuk check-in.</p></div>
<?php else: ?>
    <div class="workspace-card checkin-event">
        <div class="checkin-event-details">
            <?= view('partials/date_block', ['date' => $selected['event_date']]) ?>
            <div><h2><?= esc($selected['event_name']) ?></h2><p><?= esc(substr($selected['start_time'], 0, 5)) ?> WIB · <?= esc($selected['venue']) ?></p></div>
        </div>
        <form action="<?= site_url($role . '/check-in') ?>" method="get" class="inline-form">
            <label>Acara<select class="form-select" name="event"><?php foreach ($events as $event): ?>
                <option value="<?= esc($event['id']) ?>" <?= (int) $event['id'] === $eventId ? 'selected' : '' ?>><?= esc($event['event_name']) ?> · <?= esc(id_date($event['event_date'])) ?></option>
            <?php endforeach ?></select></label><button class="btn btn-outline" type="submit">Pilih acara</button>
        </form>
    </div>
    <?php if ($result = session()->getFlashdata('scan')): ?>
        <div class="scan-ok" role="status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><div><strong>Check-in berhasil</strong>
            <p><?= esc($result['name']) ?> · <?= esc($result['category']) ?><small><?= esc($result['code']) ?> · <?= esc(substr($result['time'], 11, 8)) ?> WIB</small></p></div>
        </div>
    <?php endif ?>
    <div class="operations-grid">
        <section class="workspace-card">
            <div class="workspace-card-header"><div><h2>Pindai QR tiket</h2><p>Gunakan kamera untuk membaca QR e-tiket.</p></div></div>
            <div class="scanner-shell">
                <div id="camera-reader"></div>
                <div class="scanner-idle" data-camera-idle>
                    <span class="scan-target"><i class="bi bi-qr-code-scan" aria-hidden="true"></i></span>
                </div>
                <button class="btn btn-scan" type="button" data-camera-toggle><i class="bi bi-camera-video" aria-hidden="true"></i> Aktifkan kamera</button>
            </div>
            <p class="camera-feedback" data-camera-status role="status"></p>
            <form class="scan-form scanner-manual" action="<?= site_url($role . '/check-in') ?>" method="post" data-scan-form>
                <?= csrf_field() ?><input type="hidden" name="event_id" value="<?= esc($eventId) ?>">
                <label>Kode tiket<input class="form-control" placeholder="ET-…" autocapitalize="characters" autocomplete="off" name="token" maxlength="80" required></label>
                <button class="btn btn-brand" type="submit">Validasi tiket</button>
            </form>
        </section>
        <section class="workspace-card">
            <div class="workspace-card-header"><h2>Kehadiran</h2></div>
            <div class="attendance-total"><strong><?= esc($admissions) ?></strong><span> dari <?= esc($issued) ?> tiket terbit</span>
                <?php if ($issued): ?><progress value="<?= esc($admissions) ?>" max="<?= esc($issued) ?>" aria-label="Kehadiran peserta"></progress><?php endif ?>
            </div>
            <div class="workspace-card-header workspace-card-divider"><h3>Check-in terbaru</h3></div>
            <?php if (!$history): ?><div class="workspace-empty workspace-empty-small"><p>Belum ada peserta yang check-in.</p></div><?php endif ?>
            <ul class="gate-activity"><?php foreach ($history as $row): ?><li><span><strong><?= esc($row['attendee_name']) ?></strong>
                <small><?= esc($row['ticket_name']) ?> · <?= esc($row['ticket_code']) ?></small></span>
                <time datetime="<?= esc(str_replace(' ', 'T', $row['checkin_time']), 'attr') ?>"><?= esc(substr($row['checkin_time'], 11, 5)) ?> WIB</time>
            </li><?php endforeach ?></ul>
        </section>
    </div>
    <script defer src="<?= base_url('assets/vendor/html5-qrcode.min.js') ?>"></script>
<?php endif ?>
<?= $this->endSection() ?>
