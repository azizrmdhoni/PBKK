<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php $path = $role . '/events' . ($event ? '/' . $event['id'] : '');
$value = static fn ($key, $default = '') => old($key, $event[$key] ?? $default, 'attr');
?>
<nav class="crumb" aria-label="Breadcrumb"><a href="<?= site_url($role . '/events') ?>">Acara</a><span aria-hidden="true">/</span><span><?= esc($title) ?></span></nav>
<div class="section-head panel-title"><div><h1><?= esc($title) ?></h1><?php if ($event): ?><p><?= esc($event['event_name']) ?></p><?php endif ?></div>
    <?php if ($event && $event['status'] === 'published'): ?><a class="btn btn-outline" href="<?= site_url('events/' . $event['slug']) ?>">Lihat acara</a><?php endif ?>
</div>
<section class="card-surface surface-pad mb-4">
    <h2>Informasi acara</h2>
    <form method="post" action="<?= site_url($path) ?>" enctype="multipart/form-data" class="management-form">
        <?= csrf_field() ?>
        <?php if ($event): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
        <label>Nama acara<input name="event_name" class="form-control" value="<?= $value('event_name') ?>" minlength="3" maxlength="160" required></label>
        <label>Kategori<select name="category_id" class="form-select" required>
            <option value="">Pilih kategori</option><?php foreach ($categories as $category): ?><option value="<?= esc($category['id']) ?>" <?= (int) $value('category_id') === (int) $category['id'] ? 'selected' : '' ?>><?= esc($category['category_name']) ?></option><?php endforeach ?>
        </select></label>
        <?php if ($role === 'admin'): ?>
        <label>Penyelenggara<select name="organizer_id" class="form-select" required>
            <option value="">Pilih penyelenggara</option>
            <?php $organizerIds = array_map('intval', array_column($organizers, 'id')); ?>
            <?php if ($event && !in_array((int) $event['organizer_id'], $organizerIds, true)): ?><option selected value="<?= esc($event['organizer_id']) ?>"><?= esc($event['organizer']) ?></option><?php endif ?>
            <?php foreach ($organizers as $organizer): ?><option value="<?= esc($organizer['id']) ?>" <?= (int) $value('organizer_id') === (int) $organizer['id'] ? 'selected' : '' ?>><?= esc($organizer['name']) ?></option><?php endforeach ?>
        </select></label>
        <?php endif ?>
        <label>Status<select name="status" class="form-select"><?php foreach (['draft', 'published', 'archived'] as $state): ?><option value="<?= esc($state) ?>" <?= $value('status', 'draft') === $state ? 'selected' : '' ?>><?= esc(status_label($state)) ?></option><?php endforeach ?></select></label>
        <label class="full-field">Deskripsi<textarea name="description" class="form-control" rows="5" maxlength="15000" required><?= old('description', $event['description'] ?? '') ?></textarea></label>
        <label>Tanggal<input name="event_date" class="form-control" type="date" value="<?= $value('event_date') ?>" required></label>
        <div class="two-fields"><label>Mulai (WIB)<input name="start_time" class="form-control" type="time" value="<?= esc(substr($value('start_time'),0,5), 'attr') ?>" required></label>
            <label>Selesai (WIB)<input name="end_time" class="form-control" type="time" value="<?= esc(substr($value('end_time'),0,5), 'attr') ?>" required></label></div>
        <label>Lokasi<input name="venue" class="form-control" value="<?= $value('venue') ?>" maxlength="140" required></label>
        <label>Kota<input name="city" class="form-control" value="<?= $value('city') ?>" maxlength="90" required></label>
        <label class="full-field">Alamat<input name="address" class="form-control" value="<?= $value('address') ?>" maxlength="240" required></label>
        <label class="full-field">Poster <small>JPG, PNG, atau WebP, maks. 4 MB</small><input name="poster" class="form-control" type="file" accept="image/jpeg,image/png,image/webp"></label>
        <div class="field-actions full-field"><button class="btn btn-brand" type="submit">Simpan acara</button><a class="btn btn-outline" href="<?= site_url($role . '/events') ?>">Kembali</a></div>
    </form>
</section>
<?php if ($event): ?>
<section class="card-surface surface-pad mb-4" id="tickets">
    <h2>Tipe tiket</h2>
    <?php foreach ($tickets as $ticket): ?><details class="admin-details">
        <summary><strong><?= esc($ticket['ticket_name']) ?></strong><span><?= esc(rp($ticket['price'])) ?> · <?= esc($ticket['sold_qty']) ?> terjual · <?= esc($ticket['reserved_qty']) ?> direservasi</span></summary>
        <?= view('partials/tier_form', ['ticket' => $ticket, 'action' => site_url($path . '/tickets')]) ?>
    </details><?php endforeach ?>
    <details class="admin-details" <?= !$tickets ? 'open' : '' ?>><summary><strong><i class="bi bi-plus-lg"></i> Tambah tipe tiket</strong></summary>
        <?= view('partials/tier_form', ['ticket' => [], 'action' => site_url($path . '/tickets')]) ?>
    </details>
</section>
<section class="card-surface surface-pad mb-4">
    <h2>Petugas check-in</h2>
    <?php foreach ($assigned as $person): ?><div class="inline-row"><span><strong><?= esc($person['name']) ?></strong><small><?= esc($person['email']) ?></small></span>
        <form action="<?= site_url($path . '/officers/' . $person['id'] . '/remove') ?>" method="post"><?= csrf_field() ?><button class="btn btn-outline btn-sm" type="submit">Hapus penugasan</button></form></div><?php endforeach ?>
    <?php if ($officers): ?><form class="inline-form mt-3" action="<?= site_url($path . '/officers') ?>" method="post"><?= csrf_field() ?>
        <label>Petugas<select name="officer_id" class="form-select" required><option value="">Pilih petugas</option>
            <?php foreach ($officers as $person): ?><option value="<?= esc($person['id']) ?>"><?= esc($person['name']) ?></option><?php endforeach ?>
        </select></label><button class="btn btn-brand" type="submit">Tugaskan</button></form><?php else: ?><p>Belum ada petugas aktif.</p><?php endif ?>
</section>
<?php if ($event['status'] !== 'archived'): ?><form method="post" action="<?= site_url($path) ?>" data-confirm="Arsipkan acara ini dari katalog?"><?= csrf_field() ?>
    <input type="hidden" name="_method" value="DELETE"><button class="btn btn-outline-danger" type="submit"><i class="bi bi-archive"></i> Arsipkan acara</button></form><?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
