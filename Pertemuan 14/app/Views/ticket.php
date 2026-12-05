<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<div class="section-head"><div><h1>E-tiket</h1><p class="code"><?= esc($ticket['ticket_code']) ?></p></div><a class="btn btn-outline" href="<?= site_url('customer/tickets') ?>">Semua tiket</a></div>
<section class="issued-ticket">
    <div class="ticket-main">
        <div class="ticket-banner"><span><?= esc($ticket['ticket_name']) ?></span><h2><?= esc($ticket['event_name']) ?></h2></div>
        <dl class="ticket-meta"><div><dt>Peserta</dt><dd><?= esc($ticket['attendee_name']) ?></dd></div>
            <div><dt>Pemesanan</dt><dd class="code"><?= esc($ticket['booking_code']) ?></dd></div>
            <div><dt>Jadwal</dt><dd><?= esc(id_date($ticket['event_date'], true)) ?> · <?= esc(substr($ticket['start_time'], 0, 5)) ?> WIB</dd></div>
            <div><dt>Lokasi</dt><dd><?= esc($ticket['venue']) ?><small><?= esc($ticket['address']) ?></small></dd></div>
        </dl>
    </div>
    <div class="ticket-stub">
        <?= view('partials/status', ['state' => $ticket['status']]) ?>
        <?php if ($qr): ?>
            <img src="<?= esc($qr, 'attr') ?>" alt="QR check-in tiket <?= esc($ticket['ticket_code'], 'attr') ?>" width="176" height="176">
            <small>Tunjukkan QR ini kepada petugas di pintu masuk. Satu e-tiket berlaku untuk satu peserta.</small>
            <button type="button" class="btn btn-outline w-100" data-open-ticket-qr><i class="bi bi-arrows-fullscreen" aria-hidden="true"></i> Perbesar QR</button>
            <dialog class="ticket-qr-dialog" id="ticket-qr" aria-labelledby="ticket-qr-title">
                <h2 id="ticket-qr-title">QR masuk acara</h2>
                <p><?= esc($ticket['attendee_name']) ?> · <?= esc($ticket['ticket_name']) ?></p>
                <img src="<?= esc($qr, 'attr') ?>" alt="Kode QR masuk" width="264" height="264">
                <p class="code"><?= esc($ticket['ticket_code']) ?></p>
                <form method="dialog"><button class="btn btn-outline" type="submit">Tutup</button></form>
            </dialog>
        <?php elseif ($ticket['status'] === 'used'): ?>
            <small>Tiket ini telah diperiksa di pintu masuk.</small>
        <?php endif ?>
        <a class="btn btn-brand w-100" href="<?= site_url('customer/tickets/' . $ticket['ticket_code'] . '/pdf') ?>"><i class="bi bi-download"></i> Unduh PDF</a>
        <?php if ($qr): ?><form method="post" action="<?= site_url('customer/tickets/' . $ticket['ticket_code'] . '/email') ?>" class="w-100"><?= csrf_field() ?><button class="btn btn-outline w-100" type="submit"><i class="bi bi-envelope"></i> Kirim ke email</button></form><?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
