<ol class="checkout-progress" aria-label="Tahap pemesanan">
    <?php foreach (['checkout' => ['person-lines-fill', 'Data peserta'], 'payment' => ['wallet2', 'Pembayaran'], 'ticket' => ['ticket-perforated', 'E-tiket']] as $key => [$icon, $label]): ?>
        <li <?= $step === $key ? 'aria-current="step"' : '' ?>><i class="bi bi-<?= esc($icon) ?>" aria-hidden="true"></i><?= esc($label) ?></li>
    <?php endforeach ?>
</ol>
