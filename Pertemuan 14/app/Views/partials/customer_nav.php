<nav class="account-nav" aria-label="Menu akun">
    <?php foreach (['dashboard' => 'Ringkasan', 'bookings' => 'Pemesanan', 'tickets' => 'E-tiket'] as $key => $label): ?>
        <a class="<?= str_starts_with(uri_string(), 'customer/' . $key) ? 'current' : '' ?>" href="<?= site_url('customer/' . $key) ?>"><?= esc($label) ?></a>
    <?php endforeach ?>
    <a href="<?= site_url('profile') ?>">Profil</a>
    <form action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?><button type="submit">Keluar</button></form>
</nav>
