<?php if (!$orders): ?>
    <div class="workspace-empty"><span class="soft-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span><p>Belum ada pemesanan.</p></div>
<?php else: ?>
    <div class="customer-order-list">
        <?php foreach ($orders as $order): ?>
            <a class="customer-order" href="<?= site_url('customer/bookings/' . $order['booking_code']) ?>">
                <span class="customer-order-name"><strong><?= esc($order['event_name']) ?></strong><small><?= esc(id_date($order['event_date'])) ?> · <?= esc($order['quantity']) ?> tiket <?= esc($order['ticket_name']) ?></small></span>
                <span class="customer-order-total"><?= esc(rp($order['total_amount'])) ?></span>
                <?= view('partials/status', ['state' => $order['status']]) ?>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </a>
        <?php endforeach ?>
    </div>
<?php endif ?>
