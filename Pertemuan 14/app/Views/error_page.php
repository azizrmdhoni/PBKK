<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<div class="empty-state"><i class="bi bi-exclamation-circle"></i><h1><?= esc($title) ?></h1><p><?= esc($message) ?></p><a class="btn btn-brand" href="<?= site_url('events') ?>">Jelajahi acara</a></div>
<?= $this->endSection() ?>
