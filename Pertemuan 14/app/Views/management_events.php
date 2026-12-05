<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<div class="section-head panel-title"><div><h1>Acara</h1><p>Kelola jadwal, publikasi, dan tipe tiket.</p></div>
    <a class="btn btn-brand" href="<?= site_url($role . '/events/new') ?>"><i class="bi bi-plus-lg"></i> Buat acara</a></div>
<section class="card-surface surface-pad">
    <?php if (!$events): ?><div class="inline-empty"><i class="bi bi-calendar-event"></i><p>Belum ada acara di ruang kerja ini.</p></div>
    <?php else: ?><div class="table-responsive"><table class="table tiketin-table" data-datatable>
        <thead><tr><th>Acara</th><th>Tanggal</th><th>Kategori</th><th>Status</th><th data-dt-order="disable">Aksi</th></tr></thead>
        <tbody><?php foreach ($events as $event): ?><tr>
            <td><div class="table-media"><img src="<?= esc(event_poster($event), 'attr') ?>" alt="" loading="lazy"><span><strong><?= esc($event['event_name']) ?></strong><small><?= esc($event['city']) ?></small></span></div></td>
            <td data-order="<?= esc($event['event_date'], 'attr') ?>"><?= esc(id_date($event['event_date'])) ?></td><td><?= esc($event['category_name']) ?></td>
            <td><?= view('partials/status', ['state' => $event['status']]) ?></td>
            <td><a class="btn btn-outline btn-sm" href="<?= site_url($role . '/events/' . $event['id']) ?>">Kelola</a></td>
        </tr><?php endforeach ?></tbody>
    </table></div><?php endif ?>
</section>
<?= view('partials/datatables') ?>
<?= $this->endSection() ?>
