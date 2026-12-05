<article class="account-ticket">
    <a href="<?= site_url('customer/tickets/' . $ticket['ticket_code']) ?>">
        <div class="account-ticket-image">
            <?php if ($ticket['poster']): ?><img src="<?= esc(event_poster($ticket), 'attr') ?>" alt="" width="640" height="350" loading="lazy">
            <?php else: ?><span class="event-poster-missing"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span><?php endif ?>
        </div>
        <div class="account-ticket-body">
            <div class="account-ticket-date"><?= esc(id_date($ticket['event_date'])) ?> · <?= esc(substr($ticket['start_time'], 0, 5)) ?> WIB</div>
            <h3><?= esc($ticket['event_name']) ?></h3>
            <p><?= esc($ticket['venue']) ?></p>
            <div class="account-ticket-stub">
                <span><strong><?= esc($ticket['attendee_name']) ?></strong><small><?= esc($ticket['ticket_name']) ?></small></span>
                <?= view('partials/status', ['state' => $ticket['status']]) ?>
            </div>
        </div>
    </a>
</article>
