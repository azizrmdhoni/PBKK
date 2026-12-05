<?php $path = 'admin/categories' . (isset($category['id']) ? '/' . $category['id'] : ''); ?>
<form class="inline-form" action="<?= site_url($path) ?>" method="post">
    <?= csrf_field() ?>
    <label>Nama kategori<input class="form-control" name="category_name" value="<?= esc($category['category_name'] ?? '', 'attr') ?>" minlength="2" maxlength="90" required></label>
    <label>Ikon<select class="form-select" name="icon">
        <?php foreach (['calendar-event' => 'Kalender', 'music-note-beamed' => 'Musik', 'brush' => 'Kuas', 'mic' => 'Mikrofon', 'palette' => 'Seni', 'people' => 'Orang'] as $icon => $name): ?>
            <option value="<?= esc($icon) ?>" <?= $icon === ($category['icon'] ?? '') ? 'selected' : '' ?>><?= esc($name) ?></option>
        <?php endforeach ?>
    </select></label>
    <button class="btn btn-brand" type="submit">Simpan</button>
</form>
