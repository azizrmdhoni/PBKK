<article class="event-card">
    <a class="event-cover" href="<?= site_url('events/' . $event['slug']) ?>" tabindex="-1" aria-hidden="true">
        <?php if ($event['poster']): ?>
            <img src="<?= esc(event_poster($event), 'attr') ?>" alt="" width="700" height="394" loading="lazy">
        <?php else: ?>
            <span class="event-poster-missing"><i class="bi bi-calendar-event" aria-hidden="true"></i></span>
        <?php endif ?>
    </a>
    <div class="event-card-body">
        <div class="event-meta"><span class="event-date"><?= esc(id_date($event['event_date'])) ?></span><span><?= esc($event['category_name']) ?></span></div>
        <h3><a href="<?= site_url('events/' . $event['slug']) ?>"><?= esc($event['event_name']) ?></a></h3>
        <div class="event-location"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= esc($event['venue']) ?>, <?= esc($event['city']) ?></div>
        <div class="event-card-foot">
            <span><?= $event['price'] === null ? 'Tiket belum tersedia' : ($event['price'] == 0 ? 'Gratis' : 'Mulai dari <strong>' . esc(rp($event['price'])) . '</strong>') ?></span>
        </div>
    </div>
</article>
