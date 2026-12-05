<?php [$day, $month] = explode(' ', id_date($date), 3); ?>
<time class="date-block" datetime="<?= esc(substr($date, 0, 10), 'attr') ?>"><strong><?= esc($day) ?></strong><span><?= esc($month) ?></span></time>
