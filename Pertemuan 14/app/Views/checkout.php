<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<nav class="crumb" aria-label="Breadcrumb"><a href="<?= site_url('events/' . $event['slug']) ?>"><?= esc($event['event_name']) ?></a><span aria-hidden="true">/</span><span>Checkout</span></nav>
<?= view('partials/checkout_progress', ['step' => 'checkout']) ?>
<section class="section-head"><div><h1>Checkout</h1><p>Isi data sesuai identitas setiap peserta.</p></div></section>
<form method="post" action="<?= site_url('customer/bookings') ?>" class="checkout-grid" data-checkout data-price="<?= esc($ticket['price']) ?>" data-fee="<?= esc($fee) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="event_id" value="<?= esc($event['id']) ?>">
    <input type="hidden" name="request_id" value="<?= esc($requestId, 'attr') ?>">
    <input type="hidden" name="ticket_id" value="<?= esc($ticket['id']) ?>">
    <section class="card-surface surface-pad">
        <div class="section-head compact"><h2>Data peserta</h2>
            <label class="quantity-field">Jumlah tiket
                <select class="form-select" data-quantity>
                    <?php for ($i = 1; $i <= $max; $i++): ?><option value="<?= $i ?>"><?= $i ?> tiket</option><?php endfor ?>
                </select>
            </label>
        </div>
        <div data-participants>
            <fieldset class="attendee">
                <legend>Peserta 1</legend>
                <label>Nama lengkap<input class="form-control" autocomplete="name" name="attendee_name[]" maxlength="120" minlength="2" value="<?= esc($account['name'], 'attr') ?>" required></label>
                <label>Email<input class="form-control" autocomplete="email" name="attendee_email[]" type="email" maxlength="190" value="<?= esc($account['email'], 'attr') ?>" required></label>
            </fieldset>
        </div>
    </section>
    <aside class="card-surface surface-pad checkout-summary">
        <h2>Ringkasan pesanan</h2>
        <div class="checkout-event"><img src="<?= esc(event_poster($event), 'attr') ?>" alt="">
            <div><strong><?= esc($event['event_name']) ?></strong><small><?= esc(id_date($event['event_date'])) ?> · <?= esc($event['venue']) ?></small><small><?= esc($ticket['ticket_name']) ?></small></div>
        </div>
        <dl class="price-list mb-3">
            <div><dt>Subtotal</dt><dd data-subtotal><?= esc(rp($ticket['price'])) ?></dd></div>
            <div><dt>Biaya layanan</dt><dd><?= esc(rp($fee)) ?></dd></div>
            <div class="grand-total"><dt>Total</dt><dd data-total aria-live="polite"><?= esc(rp($ticket['price'] + $fee)) ?></dd></div>
        </dl>
        <button class="btn btn-brand w-100" type="submit"><?= $ticket['price'] > 0 ? 'Lanjut ke pembayaran' : 'Pesan tiket gratis' ?></button>
    </aside>
</form>
<?= $this->endSection() ?>
