<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>E-tiket <?= esc($ticket['ticket_code']) ?></title></head>
<style>
@page { margin: 24pt; }
body { margin: 0; color: #15243a; font: 10pt DejaVu Sans, sans-serif; line-height: 1.32; }
.header { background: #10294c; color: #fff; border-top: 5pt solid #2563eb; padding: 15pt 17pt 13pt; }
.header .brand { letter-spacing: 2pt; text-transform: uppercase; font-weight: bold; color: #c3dbff; font-size: 9pt; }
.header h1 { margin: 5pt 0 4pt; font-size: <?= mb_strlen($ticket['event_name']) > 78 ? '14pt' : '20pt' ?>; line-height: 1.16; }
.header .date { color: #e0ebfc; }
.pass { width: 100%; border-collapse: collapse; table-layout: fixed; border: 1pt solid #cad7e8; }
.pass td { vertical-align: top; }
.pass-details { padding: 13pt 16pt; width: 64%; overflow-wrap: break-word; }
.stub { width: 36%; text-align: center; padding: 12pt 9pt; border-left: 1pt dashed #9bafcc; }
.label { color: #54657d; text-transform: uppercase; letter-spacing: .65pt; font-size: 7.5pt; }
.field { margin: 0 0 7pt; overflow-wrap: break-word; }
.field strong { font-size: 10pt; }
.address { color: #40516a; font-size: 9pt; }
.code { font-family: DejaVu Sans Mono, monospace; font-size: 9pt; }
.status { font-size: 8pt; font-weight: bold; color: #123b72; background: #edf3ff; padding: 4pt 7pt; }
.qr { margin: 5pt auto 1pt; width: 100pt; height: 100pt; }
.note { color: #4d5e76; font-size: 8pt; margin: 7pt 0 0; }
</style>
<body>
<div class="header">
    <div class="brand">Tiketin / E-tiket masuk</div>
    <h1><?= esc($ticket['event_name']) ?></h1>
    <div class="date"><?= esc(id_date($ticket['event_date'], true)) ?> · <?= esc(substr($ticket['start_time'], 0, 5)) ?> WIB</div>
</div>
<table class="pass"><tr>
    <td class="pass-details">
        <div class="field"><span class="label">Nama peserta</span><br><strong><?= esc($ticket['attendee_name']) ?></strong></div>
        <div class="field"><span class="label">Kategori tiket</span><br><strong><?= esc($ticket['ticket_name']) ?></strong></div>
        <div class="field"><span class="label">Lokasi</span><br><strong><?= esc($ticket['venue']) ?></strong><br><span class="address"><?= esc($ticket['address']) ?></span></div>
        <div class="field"><span class="label">Nomor pemesanan</span><br><span class="code"><?= esc($ticket['booking_code']) ?></span></div>
    </td>
    <td class="stub">
        <span class="status"><?= esc(status_label($ticket['status'])) ?></span><br>
        <?php if ($qr): ?><img class="qr" src="<?= esc($qr, 'attr') ?>" width="133" height="133" alt="Kode QR masuk"><br><?php endif ?>
        <span class="code"><?= esc($ticket['ticket_code']) ?></span>
        <?php if ($qr): ?><div class="note">Pindai di pintu masuk</div><?php endif ?>
    </td>
</tr></table>
<?php if ($qr): ?><p class="note">Satu e-tiket berlaku untuk satu peserta dan satu kali check-in. Tunjukkan QR ini langsung kepada petugas.</p><?php endif ?>
</body></html>
