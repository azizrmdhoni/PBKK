<form class="management-form" method="post" action="<?= esc($action, 'attr') ?>">
    <?= csrf_field() ?>
    <?php if (isset($ticket['id'])): ?><input type="hidden" name="ticket_id" value="<?= esc($ticket['id']) ?>"><?php endif ?>
    <label>Nama tipe tiket<input name="ticket_name" class="form-control" value="<?= esc($ticket['ticket_name'] ?? '', 'attr') ?>" maxlength="100" required></label>
    <label>Harga (Rp)<input name="price" class="form-control" type="number" min="0" max="1000000000" value="<?= esc($ticket['price'] ?? '', 'attr') ?>" required></label>
    <label>Kuota<input name="quota" class="form-control" type="number" min="1" max="1000000" value="<?= esc($ticket['quota'] ?? '', 'attr') ?>" required></label>
    <label>Maks. per pesanan<input name="max_per_order" class="form-control" type="number" min="1" max="20" value="<?= esc($ticket['max_per_order'] ?? 5, 'attr') ?>" required></label>
    <label>Mulai dijual (WIB)<input name="sale_start" class="form-control" type="datetime-local" value="<?= esc(str_replace(' ', 'T', substr($ticket['sale_start'] ?? '', 0, 16)), 'attr') ?>" required></label>
    <label>Akhir penjualan (WIB)<input name="sale_end" class="form-control" type="datetime-local" value="<?= esc(str_replace(' ', 'T', substr($ticket['sale_end'] ?? '', 0, 16)), 'attr') ?>" required></label>
    <label>Status<select name="status" class="form-select"><option value="active">Aktif</option><option value="inactive" <?= ($ticket['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></label>
    <div class="field-actions"><button class="btn btn-brand" type="submit">Simpan tipe tiket</button></div>
</form>
