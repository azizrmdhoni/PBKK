<!doctype html><html lang="id"><meta charset="utf-8"><style>
@page { margin: 44px; } body { color: #182a40; font: 13px DejaVu Sans, sans-serif; }
header { padding: 18px 24px; background: #123b72; color: white; }
h1 { margin: 8px 0 0; font-size: 22px; } .content { padding: 12px 24px; border: 1px solid #dbe4ef; }
table { width: 100%; border-collapse: collapse; } td { border-top: 1px solid #dbe4ef; padding: 9px 0; }
td + td { text-align: right; } .total { font-size: 16px; font-weight: bold; color: #123b72; }
</style><body>
<header>Tiketin<h1>Bukti pembayaran</h1></header>
<section class="content">
    <p><strong><?= esc($booking['event_name']) ?></strong><br><?= esc($booking['quantity']) ?> × <?= esc($booking['ticket_name']) ?></p>
    <p>Pemesanan <?= esc($booking['booking_code']) ?><br>Pemesan <?= esc($buyer['name']) ?>
    <?php if ($payment): ?><br>Referensi <?= esc($payment['payment_reference']) ?>
        <br>Metode <?= esc(\App\Services\PaymentChannels::label($payment['gateway_channel'] ?? $payment['checkout_channel'] ?? $payment['payment_method'])) ?>
        <br>Dibayar <?= esc(id_date($payment['paid_at'], true)) ?> · <?= esc(substr($payment['paid_at'], 11, 5)) ?> WIB<?php endif ?></p>
    <table><tr><td>Subtotal</td><td><?= esc(rp($booking['subtotal'])) ?></td></tr>
    <tr><td>Biaya layanan</td><td><?= esc(rp($booking['admin_fee'])) ?></td></tr>
    <?php if ((int) $booking['discount']): ?><tr><td>Diskon</td><td><?= esc(rp($booking['discount'])) ?></td></tr><?php endif ?>
    <tr class="total"><td>Total lunas</td><td><?= esc(rp($booking['total_amount'])) ?></td></tr></table>
</section>
</body></html>
