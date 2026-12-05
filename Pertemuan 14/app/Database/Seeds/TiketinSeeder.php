<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

final class TiketinSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin', 'organizer', 'officer', 'customer'] as $role) {
            if (!$this->db->table('roles')->where('role_name', $role)->countAllResults()) {
                $this->db->table('roles')->insert(['role_name' => $role]);
            }
        }
        foreach (['Musik' => 'music-note-beamed', 'Workshop' => 'brush', 'Konferensi' => 'mic',
            'Seni & Budaya' => 'palette', 'Komunitas' => 'people'] as $name => $icon) {
            if (!$this->db->table('event_categories')->where('category_name', $name)->countAllResults()) {
                $this->db->table('event_categories')->insert(['category_name' => $name, 'icon' => $icon]);
            }
        }
        if (ENVIRONMENT === 'production' || !filter_var(env('tiketin.demo', false), FILTER_VALIDATE_BOOL)) {
            $email = strtolower((string) env('tiketin.adminEmail', ''));
            $password = (string) env('tiketin.adminPassword', '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
                throw new \RuntimeException('Atur tiketin.adminEmail dan tiketin.adminPassword (minimal 12 karakter).');
            }
            $this->user('admin', 'Administrator', $email, $password);
            return;
        }
        $this->user('admin', 'Admin Tiketin', 'admin@tiketin.test', 'TiketinDemo!26');
        $organizer = $this->user('organizer', 'Studio Kolektif', 'organizer@tiketin.test', 'TiketinDemo!26');
        $officer = $this->user('officer', 'Petugas Pintu', 'officer@tiketin.test', 'TiketinDemo!26');
        $this->user('customer', 'Nara Pratama', 'customer@tiketin.test', 'TiketinDemo!26');

        $events = [
            ['Malam Nada Festival', 'malam-nada', 'Musik', 'Jakarta', 'Pos Bloc Jakarta', 'Jl. Pos No. 2, Pasar Baru, Jakarta Pusat', 26, 185000, 'hero.webp',
                "Satu malam untuk musik yang paling dekat dengan kita. Dengarkan set dari musisi independen, telusuri pasar rilisan fisik, dan temui kolektif musik lokal di Pos Bloc Jakarta.\n\nPintu dibuka pukul 17.00 WIB. Bawa e-tiket dan identitas saat check-in."],
            ['Suara Kota Live', 'suara-kota', 'Musik', 'Bandung', 'The Hallway Space', 'Pasar Kosambi, Jl. Jend. Ahmad Yani No. 221', 10, 125000, 'music.webp',
                'Pertunjukan langsung dari skena independen Bandung. Tiga penampil, satu ruangan, dan set yang dirancang khusus untuk malam ini.'],
            ['Design Forward', 'design-forward', 'Konferensi', 'Jakarta', 'M Bloc Space', 'Jl. Panglima Polim No. 37, Jakarta Selatan', 14, 250000, 'design.webp',
                'Sehari bersama praktisi desain produk dan kreatif. Dengarkan proses di balik karya mereka dan ikuti sesi diskusi bersama pembicara.'],
            ['Tanah & Tangan', 'tanah-dan-tangan', 'Workshop', 'Yogyakarta', 'Studio Tanah Liat', 'Jl. Tirtodipuran, Mantrijeron, Yogyakarta', 19, 175000, 'pottery.webp',
                'Kenali teknik dasar membentuk tanah liat dan buat satu karya dengan tangan sendiri. Bahan, alat, dan pembakaran karya sudah termasuk.'],
            ['Ruang Rupa', 'ruang-rupa', 'Seni & Budaya', 'Surabaya', 'Galeri Orasis', 'Jl. HR Muhammad, Surabaya', 22, 85000, 'arts.webp',
                'Pameran karya kontemporer yang merangkai ruang, warna, dan pengalaman sehari-hari. Tiket mencakup tur pengantar selama 30 menit.'],
        ];

        foreach ($events as [$name, $slug, $category, $city, $venue, $address, $offset, $price, $image, $description]) {
            if ($this->db->table('events')->where('slug', $slug)->countAllResults()) {
                continue;
            }
            $categoryId = $this->db->table('event_categories')->where('category_name', $category)->get()->getRow('id');
            $date = date('Y-m-d', strtotime("+{$offset} days"));
            $now = date('Y-m-d H:i:s');
            $this->db->table('events')->insert([
                'organizer_id' => $organizer, 'category_id' => $categoryId, 'event_name' => $name, 'slug' => $slug,
                'description' => $description, 'poster' => 'assets/images/' . $image, 'event_date' => $date,
                'start_time' => $category === 'Musik' ? '17:00:00' : '10:00:00',
                'end_time' => $category === 'Musik' ? '22:00:00' : '15:00:00',
                'venue' => $venue, 'address' => $address, 'city' => $city, 'status' => 'published',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $event = $this->db->insertID();
            $this->db->table('event_officers')->insert(['event_id' => $event, 'officer_id' => $officer, 'assigned_at' => $now]);
            foreach (['Regular' => $price, 'VIP' => $price + 100000] as $ticket => $amount) {
                $this->db->table('ticket_categories')->insert([
                    'event_id' => $event, 'ticket_name' => $ticket, 'price' => $amount, 'quota' => $ticket === 'VIP' ? 30 : 120,
                    'max_per_order' => 5, 'sale_start' => $now, 'sale_end' => $date . ' 09:00:00', 'status' => 'active',
                ]);
            }
        }
    }

    private function user(string $role, string $name, string $email, string $password): int
    {
        $existing = $this->db->table('users')->where('email', $email)->get()->getRow('id');
        if ($existing) {
            return (int) $existing;
        }
        $this->db->table('users')->insert([
            'role_id' => $this->db->table('roles')->where('role_name', $role)->get()->getRow('id'),
            'name' => $name, 'email' => $email, 'password' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active', 'created_at' => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insertID();
    }
}
