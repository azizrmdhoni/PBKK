<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php $query = http_build_query($filters); ?>
<div class="section-head panel-title"><div><h1>Laporan</h1><p>Filter transaksi dan kehadiran, lalu unduh hasilnya.</p></div></div>
<section class="card-surface surface-pad mb-4">
    <form class="report-filter" action="<?= site_url($role . '/reports') ?>" method="get">
        <label>Jenis laporan<select name="type" class="form-select"><?php foreach ($types as $value => $label): ?>
            <option value="<?= esc($value) ?>" <?= $filters['type'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
        <?php endforeach ?></select></label>
        <label>Acara<select name="event" class="form-select"><option value="0">Semua acara</option><?php foreach ($events as $event): ?>
            <option value="<?= esc($event['id']) ?>" <?= $filters['event'] === (int) $event['id'] ? 'selected' : '' ?>><?= esc($event['event_name']) ?></option>
        <?php endforeach ?></select></label>
        <label>Dari tanggal<input class="form-control" name="from" type="date" value="<?= esc($filters['from'], 'attr') ?>" required></label>
        <label>Sampai tanggal<input class="form-control" name="to" type="date" value="<?= esc($filters['to'], 'attr') ?>" required></label>
        <button class="btn btn-brand" type="submit">Terapkan</button>
    </form>
</section>
<section class="card-surface surface-pad">
    <div class="section-head compact"><div><h2><?= esc($types[$filters['type']]) ?></h2><p><?= esc(id_date($filters['from'])) ?> – <?= esc(id_date($filters['to'])) ?></p></div>
        <div class="field-actions"><a class="btn btn-outline btn-sm" href="<?= site_url($role . '/reports/pdf?' . $query) ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
            <a class="btn btn-outline btn-sm" href="<?= site_url($role . '/reports/xlsx?' . $query) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a></div>
    </div>
    <?php if (!$report['rows']): ?><div class="inline-empty"><i class="bi bi-bar-chart-line"></i><p>Tidak ada data pada periode ini.</p></div>
    <?php else: ?><div class="table-responsive"><table class="table tiketin-table" data-datatable>
        <thead><tr><?php foreach ($report['columns'] as $column): ?><th><?= esc($column) ?></th><?php endforeach ?></tr></thead>
        <tbody><?php foreach ($report['rows'] as $row): ?><tr><?php foreach ($row as $value): ?><td><?= esc($value) ?></td><?php endforeach ?></tr><?php endforeach ?></tbody>
    </table></div><?php if (count($report['rows']) === 100): ?><small>Pratinjau menampilkan maksimal 100 baris. Unduhan mencakup semua hasil.</small><?php endif ?><?php endif ?>
</section>
<?= view('partials/datatables') ?>
<?= $this->endSection() ?>
