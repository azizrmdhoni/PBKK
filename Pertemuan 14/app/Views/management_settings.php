<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<div class="section-head panel-title"><div><h1><?= esc($title) ?></h1><p><?= $mode === 'users' ? 'Kelola akses pelanggan, penyelenggara, dan petugas.' : 'Atur kategori yang tersedia di katalog acara.' ?></p></div></div>
<?php if ($mode === 'users'): ?>
<section class="card-surface surface-pad mb-4">
    <details class="admin-details top-form"><summary><strong><i class="bi bi-person-plus"></i> Tambah pengguna</strong></summary>
        <?= view('partials/user_form', ['user' => [], 'roles' => $roles]) ?>
    </details>
</section>
<section class="card-surface surface-pad">
    <div class="table-responsive"><table class="table tiketin-table" data-datatable>
        <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th data-dt-order="disable">Aksi</th></tr></thead>
        <tbody><?php foreach ($users as $user): ?><tr><td><?= esc($user['name']) ?></td><td><?= esc($user['email']) ?></td>
            <td><?= esc(role_label($user['role'])) ?></td><td><?= view('partials/status', ['state' => $user['status']]) ?></td>
            <td><a class="btn btn-outline btn-sm" href="#user-<?= esc($user['id']) ?>" data-reveal="user-<?= esc($user['id']) ?>">Sunting</a></td></tr><?php endforeach ?>
        </tbody>
    </table></div>
</section>
<?php foreach ($users as $user): ?>
<details class="card-surface surface-pad admin-details user-edit mt-3" id="user-<?= esc($user['id']) ?>">
    <summary><strong><?= esc($user['name']) ?></strong><span><?= esc($user['email']) ?></span></summary>
    <?= view('partials/user_form', compact('user', 'roles')) ?>
</details>
<?php endforeach ?>
<?= view('partials/datatables') ?>
<?php else: ?>
<section class="card-surface surface-pad">
    <details class="admin-details" open><summary><strong><i class="bi bi-plus-lg"></i> Tambah kategori</strong></summary><?= view('partials/category_form', ['category' => []]) ?></details>
    <?php foreach ($categories as $category): ?><details class="admin-details"><summary><strong><i class="bi bi-<?= esc($category['icon']) ?>"></i> <?= esc($category['category_name']) ?></strong></summary>
        <?= view('partials/category_form', compact('category')) ?>
    </details><?php endforeach ?>
</section>
<?php endif ?>
<?= $this->endSection() ?>
