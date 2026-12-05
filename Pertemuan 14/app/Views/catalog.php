<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<?php if ($home): ?>
    <section class="directory <?= $featured ? 'directory-featured' : '' ?>" aria-labelledby="directory-title">
        <div class="directory-search">
            <h1 id="directory-title">Temukan<br class="hero-line"> acara<span>.</span></h1>
            <form class="directory-form" action="<?= site_url('events') ?>" method="get" role="search">
                <label for="home-search" class="visually-hidden">Nama acara, kota, atau lokasi</label>
                <input class="form-control" id="home-search" type="search" name="q" maxlength="120" placeholder="Cari acara atau kota">
                <button class="btn btn-brand" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Cari</button>
            </form>
        </div>
        <?php if ($featured): ?>
            <a class="directory-event" href="<?= site_url('events/' . $featured['slug']) ?>">
                <div class="directory-event-media"><img src="<?= esc(event_poster($featured), 'attr') ?>" alt="" width="700" height="394" fetchpriority="high"></div>
                <div class="directory-event-caption">
                    <div><span><?= esc($featured['category_name']) ?></span><strong><?= esc($featured['event_name']) ?></strong></div>
                    <small><?= esc(id_date($featured['event_date'])) ?> · <?= esc($featured['city']) ?></small>
                </div>
            </a>
        <?php endif ?>
    </section>
    <?php if ($categories): ?><nav class="directory-categories" aria-label="Kategori acara">
        <a class="category-all" href="<?= site_url('events') ?>">Semua acara</a>
        <?php foreach ($categories as $category): ?>
            <a href="<?= site_url('events?category=' . $category['id']) ?>"><i class="bi bi-<?= esc($category['icon'], 'attr') ?>" aria-hidden="true"></i><?= esc($category['category_name']) ?></a>
        <?php endforeach ?>
    </nav><?php endif ?>
<?php else: ?>
    <header class="catalog-heading"><h1>Katalog acara</h1></header>
    <form class="card-surface catalog-filter" action="<?= site_url('events') ?>" method="get" role="search">
        <label>Cari acara<input class="form-control" name="q" type="search" value="<?= esc($filters['q'], 'attr') ?>" maxlength="120" placeholder="Nama acara atau lokasi"></label>
        <label>Kategori<select class="form-select" name="category"><option value="0">Semua kategori</option>
            <?php foreach ($categories as $category): ?><option value="<?= esc($category['id']) ?>" <?= $filters['category'] === (int) $category['id'] ? 'selected' : '' ?>><?= esc($category['category_name']) ?></option><?php endforeach ?>
        </select></label>
        <label>Kota<select class="form-select" name="city"><option value="">Semua kota</option>
            <?php foreach ($cities as $city): ?><option <?= $filters['city'] === $city ? 'selected' : '' ?>><?= esc($city) ?></option><?php endforeach ?>
        </select></label>
        <label>Urutkan<select class="form-select" name="sort">
            <?php foreach (['date' => 'Jadwal terdekat', 'popular' => 'Terpopuler', 'latest' => 'Baru ditambahkan'] as $sort => $label): ?>
                <option value="<?= esc($sort) ?>" <?= $filters['sort'] === $sort ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach ?>
        </select></label>
        <button class="btn btn-brand" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Cari</button>
    </form>
<?php endif ?>
<section class="event-section">
    <div class="section-head">
        <div><h2><?= $home ? 'Acara mendatang' : 'Hasil pencarian' ?></h2>
            <?php if (!$home && $filters['q'] !== ''): ?><p>Pencarian untuk “<?= esc($filters['q']) ?>”</p><?php endif ?>
        </div>
        <?php if ($home): ?><a class="text-link" href="<?= site_url('events') ?>">Lihat semua acara</a><?php endif ?>
    </div>
    <?php if ($events): ?>
        <div class="event-grid"><?php foreach ($events as $event): ?><?= view('partials/event_card', compact('event')) ?><?php endforeach ?></div>
        <?php if (isset($pager)): ?><div class="page-links"><?= $pager->links() ?></div><?php endif ?>
    <?php else: ?>
        <div class="empty-state"><i class="bi bi-calendar2-x" aria-hidden="true"></i><h3>Belum ada acara</h3>
            <p><?= $home ? 'Acara yang dipublikasikan akan muncul di sini.' : 'Coba kata kunci atau filter yang berbeda.' ?></p>
            <?php if (!$home): ?><a class="btn btn-outline" href="<?= site_url('events') ?>">Reset filter</a><?php endif ?>
        </div>
    <?php endif ?>
</section>
<?php if ($home && $latest): ?>
    <section class="event-section latest-section">
        <div class="section-head"><h2>Baru ditambahkan</h2><a class="text-link" href="<?= site_url('events?sort=latest') ?>">Lihat terbaru</a></div>
        <div class="event-grid"><?php foreach ($latest as $event): ?><?= view('partials/event_card', compact('event')) ?><?php endforeach ?></div>
    </section>
<?php endif ?>
<?= $this->endSection() ?>
