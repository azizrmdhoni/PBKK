<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php
use App\Services\PaymentChannels;

$paid = $booking['status'] === 'paid';
$pending = $booking['status'] === 'pending';
$active = array_values(array_filter($payments, static fn ($payment) => $payment['payment_status'] === 'pending'))[0] ?? null;
$needsReview = in_array('review', array_column($payments, 'payment_status'), true);
$canPay = $pending && $deadline > time() && !$needsReview;
$path = 'customer/bookings/' . $booking['booking_code'];
?>
<?= view('partials/checkout_progress', ['step' => $paid ? 'ticket' : 'payment']) ?>
<div class="section-head"><div><h1><?= $paid ? 'Pembayaran terkonfirmasi' : 'Pembayaran tiket' ?></h1><p class="code"><?= esc($booking['booking_code']) ?></p></div>
    <div class="field-actions">
        <?= view('partials/status', ['state' => $booking['status']]) ?>
        <?php if ($paid): ?><a class="btn btn-outline btn-sm" href="<?= site_url($path . '/receipt') ?>"><i class="bi bi-download"></i> Bukti pembayaran</a><?php endif ?>
    </div>
</div>
<div class="payment-layout">
    <section class="card-surface surface-pad payment-options">
        <?php if ($paid): ?>
            <div class="payment-confirmed"><i class="bi bi-check-circle-fill" aria-hidden="true"></i><div><h2>E-tiket siap digunakan</h2><p>Buka QR sesuai nama peserta atau unduh PDF untuk ditunjukkan di pintu masuk.</p></div></div>
            <div class="list-rows"><?php foreach ($tickets as $ticket): ?>
                <a class="small-order" href="<?= site_url('customer/tickets/' . $ticket['ticket_code']) ?>"><i class="bi bi-ticket-perforated" aria-hidden="true"></i><span><?= esc($ticket['attendee_name']) ?><small><?= esc($ticket['ticket_code']) ?></small></span><b>Lihat e-tiket</b></a>
            <?php endforeach ?></div>
        <?php elseif ($needsReview): ?>
            <h2>Pembayaran sedang ditinjau</h2><p>Hubungi penyelenggara dengan menyertakan nomor pemesanan di atas.</p>
        <?php elseif ($mode === 'midtrans' && ($active || $canPay)): ?>
            <?php if (!$gatewayReady): ?>
                <h2>Pembayaran belum tersedia</h2><p>Hubungi penyelenggara untuk informasi lebih lanjut.</p>
            <?php elseif ($active): ?>
                <h2><?= esc(PaymentChannels::label($active['gateway_channel'] ?? $active['checkout_channel'] ?? null)) ?></h2>
                <p class="text-muted">Referensi pembayaran <strong class="code"><?= esc($active['payment_reference']) ?></strong></p>
                <p><?= $canPay ? 'Lanjutkan pembayaran di Midtrans. Jika sudah membayar, periksa status tagihan di bawah.' : 'Batas pembayaran telah lewat. Tiketin sedang mencocokkan status tagihan dengan Midtrans.' ?></p>
                <div class="field-actions">
                    <?php if ($canPay): ?><form method="post" action="<?= site_url('customer/payments') ?>"><?= csrf_field() ?><input type="hidden" name="booking_code" value="<?= esc($booking['booking_code'], 'attr') ?>"><button class="btn btn-brand" type="submit">Lanjutkan pembayaran</button></form><?php endif ?>
                    <form method="post" action="<?= site_url($path . '/payment-status') ?>"><?= csrf_field() ?><button class="btn btn-outline" type="submit"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Cek status pembayaran</button></form>
                </div>
            <?php else: ?>
                <h2>Pilih metode pembayaran</h2>
                <p class="text-muted">Kode bayar dan instruksi akan muncul di halaman Midtrans.</p>
                <form method="post" action="<?= site_url('customer/payments') ?>">
                    <?= csrf_field() ?><input type="hidden" name="booking_code" value="<?= esc($booking['booking_code'], 'attr') ?>">
                    <?php if ($channels): ?><fieldset class="payment-channel-group">
                        <legend class="visually-hidden">Metode pembayaran</legend>
                        <?php foreach ($channels as $key => [$label, $hint, $icon]): ?>
                            <label class="payment-channel"><span class="channel-icon"><i class="bi bi-<?= esc($icon) ?>" aria-hidden="true"></i></span>
                                <span><strong><?= esc($label) ?></strong><small><?= esc($hint) ?></small></span>
                                <input type="radio" class="form-check-input" name="channel" value="<?= esc($key, 'attr') ?>" required></label>
                        <?php endforeach ?>
                    </fieldset><?php endif ?>
                    <button class="btn btn-brand w-100" type="submit"><i class="bi bi-lock" aria-hidden="true"></i> Bayar <?= esc(rp($booking['total_amount'])) ?></button>
                </form>
            <?php endif ?>
        <?php elseif ($canPay): ?>
            <h2>Pembayaran</h2>
            <?php if (!$active): ?>
                <form method="post" action="<?= site_url('customer/payments') ?>"><?= csrf_field() ?>
                    <input type="hidden" name="booking_code" value="<?= esc($booking['booking_code'], 'attr') ?>">
                    <button type="submit" class="btn btn-brand">Buat tagihan</button>
                </form>
            <?php elseif ($mode === 'demo'): ?>
                <p class="text-muted">Pembayaran ini berjalan di lingkungan pengujian.</p>
                <form method="post" action="<?= site_url('customer/payments/demo') ?>"><?= csrf_field() ?>
                    <input type="hidden" name="booking_code" value="<?= esc($booking['booking_code'], 'attr') ?>">
                    <button type="submit" class="btn btn-brand">Simulasikan pembayaran</button>
                </form>
            <?php else: ?>
                <p><?= nl2br(esc((string) env('tiketin.manualInstructions', '') ?: 'Hubungi penyelenggara untuk instruksi pembayaran.')) ?></p>
            <?php endif ?>
        <?php else: ?>
            <h2><?= esc(status_label($booking['status'])) ?></h2>
            <a class="text-link" href="<?= site_url('events') ?>">Jelajahi acara</a>
        <?php endif ?>
        <?php if ($canPay && (!$active || $mode !== 'midtrans')): ?>
            <form method="post" action="<?= site_url($path . '/cancel') ?>" data-confirm="Batalkan pesanan ini?" class="mt-3"><?= csrf_field() ?>
                <button type="submit" class="btn btn-outline">Batalkan pesanan</button>
            </form>
        <?php endif ?>
        <?php if ($payments): ?><div class="payment-history"><h3>Riwayat tagihan</h3>
            <?php foreach ($payments as $payment): ?><div><span><span class="code d-block"><?= esc($payment['payment_reference']) ?></span>
                <small><?= esc(PaymentChannels::label($payment['gateway_channel'] ?? $payment['checkout_channel'] ?? $payment['payment_method'])) ?></small></span>
                <?= view('partials/status', ['state' => $payment['payment_status']]) ?></div><?php endforeach ?>
        </div><?php endif ?>
    </section>
    <aside class="card-surface surface-pad payment-summary">
        <h2>Ringkasan tagihan</h2>
        <div class="checkout-event"><img src="<?= esc(event_poster($booking), 'attr') ?>" alt="">
            <div><strong><?= esc($booking['event_name']) ?></strong><small><?= esc(id_date($booking['event_date'], true)) ?> · <?= esc($booking['venue']) ?></small>
                <small><?= esc($booking['quantity']) ?> × <?= esc($booking['ticket_name']) ?></small></div>
        </div>
        <dl class="price-list">
            <div><dt>Subtotal</dt><dd><?= esc(rp($booking['subtotal'])) ?></dd></div>
            <div><dt>Biaya layanan</dt><dd><?= esc(rp($booking['admin_fee'])) ?></dd></div>
            <?php if ($booking['discount'] > 0): ?><div><dt>Diskon</dt><dd><?= esc(rp($booking['discount'])) ?></dd></div><?php endif ?>
            <div class="grand-total"><dt><?= $paid ? 'Total dibayar' : 'Total tagihan' ?></dt><dd><?= esc(rp($booking['total_amount'])) ?></dd></div>
        </dl>
        <?php if ($canPay): ?><div class="deadline"><i class="bi bi-clock" aria-hidden="true"></i><div>Bayar sebelum <?= esc(substr($booking['expired_at'], 11, 5)) ?> WIB
            <strong data-deadline="<?= esc($deadline) ?>" data-server-time="<?= time() ?>">Batas waktu pembayaran</strong></div></div><?php endif ?>
    </aside>
</div>
<?= $this->endSection() ?>
