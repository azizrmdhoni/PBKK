<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php
$columns = match ($mode) {
    'payments' => ['payment_reference' => 'Referensi', 'booking_code' => 'Pemesanan', 'event_name' => 'Acara',
        'payment_method' => 'Metode', 'amount' => 'Nominal', 'payment_status' => 'Status'],
    'tickets' => ['ticket_code' => 'Tiket', 'event_name' => 'Acara', 'attendee_name' => 'Peserta', 'ticket_name' => 'Tipe tiket',
        'checkin_time' => 'Check-in', 'status' => 'Status'],
    default => ['booking_code' => 'Kode booking', 'event_name' => 'Acara', 'buyer' => 'Pemesan',
        'booking_date' => 'Dibuat', 'total_amount' => 'Total', 'status' => 'Status'],
};
?>
<div class="section-head panel-title"><div><h1><?= esc($title) ?></h1><p><?= esc(count($rows)) ?> hasil di ruang kerja ini</p></div>
    <a class="btn btn-outline" href="<?= site_url($role . '/reports' . ($mode === 'payments' ? '?type=payments' : ($mode === 'tickets' ? '?type=attendees' : ''))) ?>">Lihat laporan</a>
</div>
<section class="card-surface surface-pad">
    <?php if (!$rows): ?><div class="inline-empty"><i class="bi bi-inbox"></i><p>Belum ada data.</p></div>
    <?php else: ?><div class="table-responsive"><table class="table tiketin-table" data-datatable>
        <thead><tr><?php foreach ($columns as $label): ?><th><?= esc($label) ?></th><?php endforeach ?><?php if ($mode === 'payments'): ?><th data-dt-order="disable">Aksi</th><?php endif ?></tr></thead>
        <tbody><?php foreach ($rows as $row): ?><tr>
            <?php foreach ($columns as $key => $label): ?>
                <td class="<?= str_contains($key, 'code') || $key === 'payment_reference' ? 'code' : '' ?>">
                    <?php if (in_array($key, ['status', 'payment_status'], true)): ?><?= view('partials/status', ['state' => $row[$key]]) ?>
                    <?php elseif (in_array($key, ['amount', 'total_amount'], true)): ?><?= esc(rp($row[$key])) ?>
                    <?php elseif ($key === 'payment_method'): ?><?= esc(\App\Services\PaymentChannels::label($row['gateway_channel'] ?? $row['checkout_channel'] ?? $row[$key])) ?>
                    <?php else: ?><?= esc($row[$key] ?? '—') ?><?php endif ?>
                </td>
            <?php endforeach ?>
            <?php if ($mode === 'payments'): ?><td>
                <?php if ($row['payment_status'] === 'pending' && in_array($row['payment_method'], ['manual','demo'], true)): ?>
                    <form class="table-actions" method="post" action="<?= site_url($role . '/payments/' . $row['id']) ?>" data-confirm="Perbarui status pembayaran ini?">
                        <?= csrf_field() ?><button class="btn btn-brand btn-sm" name="status" value="paid" type="submit">Verifikasi</button>
                        <button class="btn btn-outline btn-sm" name="status" value="failed" type="submit">Tolak</button>
                    </form>
                <?php elseif ($row['payment_status'] === 'review'): ?><span class="text-muted">Rekonsiliasi gateway</span><?php else: ?>—<?php endif ?>
            </td><?php endif ?>
        </tr><?php endforeach ?></tbody>
    </table></div><?php endif ?>
</section>
<?= view('partials/datatables') ?>
<?= $this->endSection() ?>
