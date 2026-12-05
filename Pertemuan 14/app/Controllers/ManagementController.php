<?php

namespace App\Controllers;

use App\Models\ManagementModel;
use App\Services\CheckInService;
use App\Services\TicketPass;
use App\Services\DocumentService;
use App\Services\PaymentService;
use App\Services\ReportService;
use DomainException;

final class ManagementController extends BaseController
{
    public function dashboard()
    {
        if ($this->account()['role'] === 'officer') {
            return redirect()->to($this->url('check-in'));
        }
        $this->bookingService()->expire();
        $model = $this->management();
        $events = $model->events()->countAllResults();
        $stock = $model->stock()->select('SUM(c.sold_qty) AS sold, SUM(c.quota - c.sold_qty - c.reserved_qty) AS available', false)
            ->get()->getRowArray();
        $revenue = $model->bookings(false)->selectSum('b.total_amount', 'revenue')->where('b.status', 'paid')->get()->getRow('revenue');
        $admitted = $model->tickets()->where('s.checkin_time IS NOT NULL', null, false)->countAllResults();
        $recent = $model->bookings()->orderBy('b.id', 'DESC')->get(6)->getResultArray();
        $today = date('Y-m-d');
        $upcoming = $model->events()->where('e.status', 'published')->where('e.event_date >=', $today)
            ->orderBy('e.event_date')->orderBy('e.start_time')->get(4)->getResultArray();
        $reviews = $model->payments()->where('p.payment_status', 'review')->countAllResults();
        $pending = $model->bookings(false)->where('b.status', 'pending')->countAllResults();
        $popular = $model->stock()->select('e.id, e.event_name, SUM(c.sold_qty) AS sold, SUM(c.quota) AS capacity', false)
            ->where('e.status', 'published')->where('e.event_date >=', $today)
            ->groupBy('e.id, e.event_name')->orderBy('sold', 'DESC')->orderBy('e.event_name')->get(5)->getResultArray();

        $start = date('Y-m-d', strtotime('-6 days'));
        $series = [];
        for ($offset = 0; $offset < 7; $offset++) {
            $series[date('Y-m-d', strtotime($start . " +{$offset} days"))] = 0;
        }
        $paid = $model->bookings(false)->select('DATE(b.booking_date) AS day, SUM(b.total_amount) AS total', false)
            ->where('b.status', 'paid')->where('b.booking_date >=', $start)->groupBy('DATE(b.booking_date)', false)->get()->getResultArray();
        foreach ($paid as $row) {
            if (isset($series[$row['day']])) {
                $series[$row['day']] = (int) $row['total'];
            }
        }
        return $this->panel('management_dashboard', 'Ringkasan',
            compact('events', 'stock', 'revenue', 'admitted', 'recent', 'popular', 'series', 'upcoming', 'reviews', 'pending'));
    }

    public function events(): string
    {
        $events = $this->management()->events()->orderBy('e.event_date', 'DESC')->get()->getResultArray();
        return $this->panel('management_events', 'Acara', compact('events'));
    }

    public function editEvent(?int $id = null): string
    {
        $event = $id ? $this->event($id) : null;
        $categories = $this->db->table('event_categories')->orderBy('category_name')->get()->getResultArray();
        $organizers = $this->staff('organizer');
        $tickets = $id ? $this->db->table('ticket_categories')->where('event_id', $id)->orderBy('price')->get()->getResultArray() : [];
        $officers = $this->staff('officer');
        $assigned = $id ? $this->db->table('event_officers AS a')->select('u.id, u.name, u.email')
            ->join('users AS u', 'u.id = a.officer_id')->where('a.event_id', $id)->get()->getResultArray() : [];
        return $this->panel('management_event', $event ? 'Sunting acara' : 'Buat acara',
            compact('event', 'categories', 'organizers', 'tickets', 'officers', 'assigned'));
    }

    public function saveEvent(?int $id = null)
    {
        $existing = $id ? $this->event($id) : null;
        $fields = ['event_name', 'description', 'event_date', 'start_time', 'end_time', 'venue', 'address', 'city', 'status'];
        $data = [];
        foreach ($fields as $field) {
            $data[$field] = $this->input($field);
        }
        $data['category_id'] = (int) $this->input('category_id');
        $isAdmin = $this->account()['role'] === 'admin';
        $data['organizer_id'] = $isAdmin ? (int) $this->input('organizer_id') : (int) $this->account()['id'];
        if (!$this->validateData($data, [
            'event_name' => 'required|min_length[3]|max_length[160]', 'description' => 'required|max_length[15000]',
            'event_date' => 'required|valid_date[Y-m-d]', 'start_time' => 'required|valid_date[H:i]',
            'end_time' => 'required|valid_date[H:i]', 'venue' => 'required|max_length[140]',
            'address' => 'required|max_length[240]', 'city' => 'required|max_length[90]', 'status' => 'in_list[draft,published,archived]',
            'category_id' => 'is_not_unique[event_categories.id]',
        ]) || $data['start_time'] >= $data['end_time']
            || ($isAdmin && (int) ($existing['organizer_id'] ?? 0) !== $data['organizer_id']
                && !in_array($data['organizer_id'], array_map('intval', array_column($this->staff('organizer'), 'id')), true))) {
            return redirect()->back()->withInput()->with('error', 'Periksa semua kolom dan pastikan waktu selesai setelah waktu mulai.');
        }

        $upload = $this->request->getFile('poster');
        $newFile = null;
        if ($upload && $upload->getError() !== UPLOAD_ERR_NO_FILE) {
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $type = $upload->isValid() ? $upload->getMimeType() : '';
            if (!isset($extensions[$type]) || $upload->getSize() > 4 * 1024 * 1024 || !@getimagesize($upload->getTempName())) {
                return redirect()->back()->withInput()->with('error', 'Poster harus berupa JPG, PNG, atau WebP maksimal 4 MB.');
            }
            $name = bin2hex(random_bytes(16)) . '.' . $extensions[$type];
            $upload->move(FCPATH . 'uploads', $name);
            $newFile = 'uploads/' . $name;
            $data['poster'] = $newFile;
        }
        $data['start_time'] .= ':00';
        $data['end_time'] .= ':00';
        $data['updated_at'] = date('Y-m-d H:i:s');
        $service = $this->bookingService();
        try {
            $id = $service->inTransaction(function () use ($id, $data, $isAdmin, $service) {
                if ($id) {
                    $service->lock('events', $id);
                    $current = $this->event($id);
                    if (!$isAdmin && (int) $current['organizer_id'] !== $data['organizer_id']) {
                        $this->notFound();
                    }
                    $this->db->table('events')->where('id', $id)->update($data);
                    $this->audit('event.update', 'Memperbarui ' . $data['event_name']);
                    return $id;
                }
                $prefix = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(url_title($data['event_name'], '-', true))), '-');
                $this->db->table('events')->insert($data + ['slug' => ($prefix ?: 'acara') . '-' . bin2hex(random_bytes(4)),
                    'created_at' => $data['updated_at']]);
                $newId = $this->db->insertID();
                $this->audit('event.create', 'Membuat ' . $data['event_name']);
                return $newId;
            });
        } catch (\Throwable $exception) {
            if ($newFile) {
                @unlink(FCPATH . $newFile);
            }
            throw $exception;
        }
        return redirect()->to($this->url('events/' . $id))->with('success', 'Acara tersimpan.');
    }

    public function archiveEvent(int $id)
    {
        $service = $this->bookingService();
        $service->inTransaction(function () use ($service, $id) {
            $service->lock('events', $id);
            $event = $this->event($id);
            $this->db->table('events')->where('id', $id)->update(['status' => 'archived', 'updated_at' => date('Y-m-d H:i:s')]);
            $this->audit('event.archive', 'Mengarsipkan ' . $event['event_name']);
        });
        return redirect()->to($this->url('events'))->with('success', 'Acara diarsipkan.');
    }

    public function saveTicket(int $eventId)
    {
        $this->event($eventId);
        $id = (int) $this->input('ticket_id');
        $name = $this->input('ticket_name');
        $price = $this->input('price');
        $quota = $this->input('quota');
        $max = $this->input('max_per_order');
        $start = $this->input('sale_start');
        $end = $this->input('sale_end');
        $status = $this->input('status');
        if (!$this->validateData(compact('name', 'price', 'quota', 'max', 'start', 'end', 'status'), [
            'name' => 'required|max_length[100]', 'price' => 'required|is_natural|less_than_equal_to[1000000000]',
            'quota' => 'required|is_natural_no_zero|less_than_equal_to[1000000]',
            'max' => 'required|is_natural_no_zero|less_than_equal_to[20]', 'start' => 'required|valid_date[Y-m-d\TH:i]',
            'end' => 'required|valid_date[Y-m-d\TH:i]', 'status' => 'in_list[active,inactive]',
        ]) || $start >= $end || (int) $max > (int) $quota) {
            return redirect()->back()->with('error', 'Periksa harga, kuota, batas per pesanan, dan periode penjualan.');
        }
        $service = $this->bookingService();
        try {
            $service->inTransaction(function () use ($service, $eventId, $id, $name, $price, $quota, $max, $start, $end, $status) {
                $service->lock('events', $eventId);
                $event = $this->event($eventId);
                $endTime = str_replace('T', ' ', $end) . ':00';
                if ($endTime > $event['event_date'] . ' ' . $event['start_time']) {
                    throw new DomainException('Penjualan harus berakhir paling lambat saat acara dimulai.');
                }
                $table = $this->db->table('ticket_categories');
                if ($table->where(['event_id' => $eventId, 'ticket_name' => $name])->where('id !=', $id)->countAllResults()) {
                    throw new DomainException('Nama tipe tiket sudah digunakan pada acara ini.');
                }
                $data = ['event_id' => $eventId, 'ticket_name' => $name, 'price' => (int) $price,
                    'quota' => (int) $quota, 'max_per_order' => (int) $max, 'sale_start' => str_replace('T', ' ', $start) . ':00',
                    'sale_end' => $endTime, 'status' => $status];
                if ($id) {
                    $existing = $table->where(['id' => $id, 'event_id' => $eventId])->get()->getRowArray();
                    if (!$existing) {
                        $this->notFound();
                    }
                    if ((int) $quota < $existing['reserved_qty'] + $existing['sold_qty']) {
                        throw new DomainException('Kuota harus mencakup tiket yang sudah dipesan dan terjual.');
                    }
                    $table->where('id', $id)->update($data);
                } else {
                    $table->insert($data);
                }
                $this->audit('ticket.save', 'Menyimpan tipe tiket ' . $name);
            });
        } catch (DomainException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
        return redirect()->to($this->url('events/' . $eventId . '#tickets'))->with('success', 'Tipe tiket tersimpan.');
    }

    public function assignOfficer(int $id)
    {
        $this->event($id);
        $officer = (int) $this->input('officer_id');
        if (!in_array($officer, array_map('intval', array_column($this->staff('officer'), 'id')), true)) {
            return redirect()->back()->with('error', 'Pilih petugas yang aktif.');
        }
        $this->db->table('event_officers')->ignore(true)->insert(['event_id' => $id, 'officer_id' => $officer, 'assigned_at' => date('Y-m-d H:i:s')]);
        $this->audit('officer.assign', 'Menugaskan petugas pada acara ' . $id);
        return redirect()->back()->with('success', 'Petugas ditugaskan.');
    }

    public function removeOfficer(int $id, int $officer)
    {
        $this->event($id);
        $this->db->table('event_officers')->where(['event_id' => $id, 'officer_id' => $officer])->delete();
        $this->audit('officer.remove', 'Melepas penugasan petugas pada acara ' . $id);
        return redirect()->back()->with('success', 'Penugasan dihapus.');
    }

    public function orders(): string
    {
        $this->bookingService()->expire();
        $rows = $this->management()->bookings()->orderBy('b.id', 'DESC')->get()->getResultArray();
        return $this->panel('management_transactions', 'Pemesanan', ['rows' => $rows, 'mode' => 'orders']);
    }

    public function payments(): string
    {
        $this->bookingService()->expire();
        $rows = $this->management()->payments()->orderBy('p.id', 'DESC')->get()->getResultArray();
        return $this->panel('management_transactions', 'Pembayaran', ['rows' => $rows, 'mode' => 'payments']);
    }

    public function issuedTickets(): string
    {
        $rows = $this->management()->tickets()->orderBy('t.id', 'DESC')->get()->getResultArray();
        return $this->panel('management_transactions', 'E-tiket', ['rows' => $rows, 'mode' => 'tickets']);
    }

    public function verifyPayment(int $id)
    {
        $payment = $this->management()->payments()->where('p.id', $id)->get()->getRowArray();
        if (!$payment) {
            $this->notFound();
        }
        $status = $this->input('status');
        if (!in_array($status, ['paid', 'failed'], true) || $payment['payment_status'] !== 'pending') {
            return redirect()->back()->with('error', 'Pembayaran sudah diproses atau status tidak valid.');
        }
        try {
            $result = (new PaymentService($this->db))->manual($payment, $status, (int) $this->account()['id']);
            $this->audit('payment.verify', 'Verifikasi pembayaran ' . $payment['payment_reference'] . ': ' . $result);
            return redirect()->back()->with('success', 'Status pembayaran: ' . status_label($result) . '.');
        } catch (DomainException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
    }

    public function checkIn(): string
    {
        $events = $this->management()->events()->where('e.status', 'published')->orderBy('e.event_date')->get()->getResultArray();
        $eventId = (int) $this->query('event') ?: (int) ($events[0]['id'] ?? 0);
        $history = [];
        $selected = null;
        $admissions = 0;
        $issued = 0;
        if ($eventId) {
            $selected = $this->event($eventId);
            $admitted = $this->management()->tickets()->where('e.id', $eventId)->where('s.checkin_time IS NOT NULL', null, false);
            $admissions = $admitted->countAllResults(false);
            $history = $admitted
                ->orderBy('s.checkin_time', 'DESC')->get(20)->getResultArray();
            $issued = $this->management()->tickets()->where('e.id', $eventId)->countAllResults();
        }
        return $this->panel('check_in', 'Check-in tiket', compact('events', 'eventId', 'history', 'selected', 'admissions', 'issued'));
    }

    public function scan()
    {
        $eventId = (int) $this->input('event_id');
        $event = $this->event($eventId);
        $path = $this->url('check-in?event=' . $eventId);
        if ($event['status'] !== 'published') {
            return redirect()->to($path)->with('error', 'Acara ini tidak menerima check-in.');
        }
        $token = TicketPass::read($this->input('token'));
        if ($token === null) {
            return redirect()->to($path)->with('error', 'Kode tiket tidak dapat dibaca.');
        }
        try {
            $result = (new CheckInService($this->db))->admit($eventId, (int) $this->account()['id'], $token);
            return redirect()->to($path)->with('scan', $result);
        } catch (DomainException $exception) {
            return redirect()->to($path)->with('error', $exception->getMessage());
        }
    }

    public function users(): string
    {
        $users = $this->db->table('users AS u')->select('u.id, u.name, u.email, u.phone, u.status, r.role_name AS role')
            ->join('roles AS r', 'r.id = u.role_id')->orderBy('u.name')->get()->getResultArray();
        return $this->panel('management_settings', 'Pengguna', ['users' => $users,
            'roles' => $this->db->table('roles')->get()->getResultArray(), 'mode' => 'users']);
    }

    public function saveUser(?int $id = null)
    {
        $user = $id ? $this->db->table('users')->where('id', $id)->get()->getRowArray() : null;
        if ($id && !$user) {
            $this->notFound();
        }
        $data = ['name' => $this->input('name'), 'email' => strtolower($this->input('email')), 'phone' => $this->input('phone'),
            'role_id' => (int) $this->input('role_id'), 'status' => $this->input('status')];
        $existingEmail = $this->db->table('users')->where('email', $data['email'])->where('id !=', $id ?? 0)->countAllResults();
        $password = $this->input('password');
        if (!$this->validateData($data, ['name' => 'required|min_length[2]|max_length[120]', 'email' => 'required|valid_email|max_length[190]',
                'phone' => 'permit_empty|max_length[32]', 'role_id' => 'is_not_unique[roles.id]', 'status' => 'in_list[active,inactive]'])
            || $existingEmail || ((!$id || $password !== '') && (strlen($password) < 10 || strlen($password) > 72))) {
            return redirect()->back()->with('error', 'Periksa data pengguna. Email harus unik dan kata sandi minimal 10 karakter.');
        }
        if ($user && (int) $user['role_id'] !== $data['role_id']) {
            $dependencies = $this->db->table('events')->where('organizer_id', $id)->countAllResults()
                + $this->db->table('event_officers')->where('officer_id', $id)->countAllResults();
            if ($dependencies) {
                return redirect()->back()->with('error', 'Alihkan acara dan hapus penugasan sebelum mengganti role pengguna.');
            }
        }
        if ($id === (int) $this->account()['id'] && ($data['status'] !== 'active' || $data['role_id'] !== (int) $user['role_id'])) {
            return redirect()->back()->with('error', 'Anda harus mempertahankan akses administrator akun sendiri.');
        }
        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        if ($user) {
            $this->db->table('users')->where('id', $id)->update($data);
        } else {
            $this->db->table('users')->insert($data + ['created_at' => date('Y-m-d H:i:s')]);
        }
        $this->audit('user.save', 'Menyimpan pengguna ' . $data['email']);
        return redirect()->back()->with('success', 'Data pengguna tersimpan.');
    }

    public function categories(): string
    {
        return $this->panel('management_settings', 'Kategori acara', ['mode' => 'categories',
            'categories' => $this->db->table('event_categories')->orderBy('category_name')->get()->getResultArray()]);
    }

    public function saveCategory(?int $id = null)
    {
        $name = $this->input('category_name');
        $icon = $this->input('icon');
        $table = $this->db->table('event_categories');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 90 || $table->where('category_name', $name)->where('id !=', $id ?? 0)->countAllResults()
            || !in_array($icon, ['music-note-beamed', 'brush', 'mic', 'palette', 'people', 'calendar-event'], true)) {
            return redirect()->back()->with('error', 'Nama kategori harus unik dan ikon harus valid.');
        }
        if ($id) {
            $table->where('id', $id)->update(['category_name' => $name, 'icon' => $icon]);
        } else {
            $table->insert(['category_name' => $name, 'icon' => $icon]);
        }
        $this->audit('category.save', 'Menyimpan kategori ' . $name);
        return redirect()->back()->with('success', 'Kategori tersimpan.');
    }

    public function reports(): string
    {
        $filters = $this->reportFilters();
        $report = (new ReportService($this->management()))->data(...[...array_values($filters), 100]);
        $events = $this->management()->events()->orderBy('e.event_date', 'DESC')->get()->getResultArray();
        return $this->panel('reports', 'Laporan', ['report' => $report, 'filters' => $filters, 'events' => $events,
            'types' => ReportService::TYPES]);
    }

    public function export(string $format)
    {
        if (!in_array($format, ['pdf', 'xlsx'], true)) {
            $this->notFound();
        }
        $filters = $this->reportFilters();
        $report = (new ReportService($this->management()))->data(...array_values($filters));
        $title = ReportService::TYPES[$filters['type']];
        $document = new DocumentService();
        $body = $format === 'pdf' ? $document->pdf(view('report_pdf', compact('title', 'report', 'filters')), 'landscape')
            : $document->xlsx($title, $report['columns'], $report['rows']);
        return $this->response->download('tiketin-' . $filters['type'] . '.' . $format, $body, true);
    }

    private function reportFilters(): array
    {
        $type = $this->query('type', 'sales');
        $event = max(0, (int) $this->query('event'));
        $from = $this->query('from', date('Y-m-d', strtotime('-30 days')));
        $to = $this->query('to', date('Y-m-d', strtotime($type === 'events' ? '+1 year' : '+0 days')));
        $rules = ['from' => 'valid_date[Y-m-d]', 'to' => 'valid_date[Y-m-d]'];
        if (!$this->validateData(compact('from', 'to'), $rules) || $from > $to || !isset(ReportService::TYPES[$type])) {
            $this->notFound();
        }
        if ($event) {
            $this->event($event);
        }
        return compact('type', 'event', 'from', 'to');
    }

    private function event(int $id): array
    {
        $row = $this->management()->events()->where('e.id', $id)->get()->getRowArray();
        return $row ?: $this->notFound();
    }

    private function staff(string $role): array
    {
        return $this->db->table('users AS u')->select('u.id, u.name, u.email')->join('roles AS r', 'r.id = u.role_id')
            ->where(['r.role_name' => $role, 'u.status' => 'active'])->orderBy('u.name')->get()->getResultArray();
    }

    private function management(): ManagementModel
    {
        return new ManagementModel($this->db, $this->account());
    }

    private function url(string $path): string
    {
        return site_url($this->account()['role'] . '/' . $path);
    }

    private function panel(string $view, string $title, array $data = []): string
    {
        return view($view, ['title' => $title, 'role' => $this->account()['role'], 'panel' => true] + $data);
    }
}
