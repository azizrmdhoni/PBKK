<?php

function rp(int|string $amount): string
{
    return 'Rp' . number_format((int) $amount, 0, ',', '.');
}

function id_date(string $date, bool $full = false): string
{
    $time = strtotime($date);
    $months = $full
        ? ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
        : ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $time) . ' ' . $months[(int) date('n', $time) - 1] . ' ' . date('Y', $time);
}

function status_label(string $state): string
{
    return [
        'published' => 'Terbit', 'draft' => 'Draf', 'archived' => 'Diarsipkan', 'active' => 'Aktif', 'inactive' => 'Nonaktif',
        'pending' => 'Menunggu', 'paid' => 'Lunas', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan', 'refunded' => 'Dana dikembalikan', 'review' => 'Perlu diperiksa',
        'valid' => 'Siap digunakan', 'used' => 'Sudah check-in', 'accepted' => 'Hadir',
    ][$state] ?? $state;
}

function role_label(string $role): string
{
    return ['admin' => 'Administrator', 'organizer' => 'Penyelenggara', 'officer' => 'Petugas tiket', 'customer' => 'Pelanggan'][$role] ?? $role;
}

function event_poster(array $event): string
{
    return base_url($event['poster'] ?: 'assets/images/hero.webp');
}
