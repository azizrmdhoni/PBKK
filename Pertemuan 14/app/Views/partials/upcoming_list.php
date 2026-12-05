<?php if (!$upcoming): ?>
    <div class="workspace-empty workspace-empty-small"><p>Belum ada acara mendatang.</p></div>
<?php else: ?>
    <ul class="agenda-list">
        <?php foreach ($upcoming as $item): ?>
            <li><a href="<?= site_url($role . '/events/' . $item['id']) ?>">
                <?= view('partials/date_block', ['date' => $item['event_date']]) ?>
                <span><strong><?= esc($item['event_name']) ?></strong><small><?= esc(substr($item['start_time'], 0, 5)) ?> WIB · <?= esc($item['venue']) ?></small></span>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </a></li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
