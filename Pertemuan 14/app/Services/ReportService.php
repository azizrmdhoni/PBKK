<?php

namespace App\Services;

use App\Models\ManagementModel;

final class ReportService
{
    public const TYPES = [
        'events' => 'Daftar acara', 'sales' => 'Penjualan tiket', 'payments' => 'Transaksi pembayaran',
        'revenue' => 'Pendapatan per acara', 'categories' => 'Penjualan per kategori tiket',
        'attendees' => 'Daftar peserta', 'attendance' => 'Kehadiran peserta',
    ];

    public function __construct(private readonly ManagementModel $model)
    {
    }

    public function data(string $type, int $event, string $from, string $to, ?int $limit = null): array
    {
        $group = null;
        switch ($type) {
            case 'events':
                $query = $this->model->events();
                $date = 'e.event_date';
                $columns = ['event_name' => 'Acara', 'event_date' => 'Tanggal', 'city' => 'Kota', 'venue' => 'Lokasi',
                    'category_name' => 'Kategori', 'status' => 'Status'];
                break;
            case 'payments':
                $query = $this->model->payments();
                $date = 'p.created_at';
                $columns = ['payment_reference' => 'Referensi', 'booking_code' => 'Pemesanan', 'event_name' => 'Acara',
                    'amount' => 'Nominal (Rp)', 'payment_method' => 'Metode', 'payment_status' => 'Status', 'paid_at' => 'Waktu bayar'];
                break;
            case 'revenue':
                $query = $this->model->bookings(false)->where('b.status', 'paid')
                    ->select('e.event_name, SUM(b.total_amount) AS revenue, COUNT(*) AS orders', false)->groupBy('e.id, e.event_name');
                $date = 'b.booking_date';
                $columns = ['event_name' => 'Acara', 'orders' => 'Pesanan lunas', 'revenue' => 'Pendapatan (Rp)'];
                break;
            case 'categories':
                $query = $this->model->stock()
                    ->join('booking_items AS i', 'i.ticket_category_id = c.id')->join('bookings AS b', 'b.id = i.booking_id')
                    ->where('b.status', 'paid')
                    ->select('e.event_name, c.ticket_name, SUM(i.quantity) AS sold, SUM(i.subtotal) AS revenue', false)
                    ->groupBy('e.id, e.event_name, c.id, c.ticket_name');
                $date = 'b.booking_date';
                $columns = ['event_name' => 'Acara', 'ticket_name' => 'Tipe tiket', 'sold' => 'Terjual', 'revenue' => 'Subtotal (Rp)'];
                break;
            case 'attendees':
            case 'attendance':
                $query = $this->model->tickets();
                if ($type === 'attendance') {
                    $query->where('s.checkin_time IS NOT NULL', null, false);
                }
                $date = $type === 'attendance' ? 's.checkin_time' : 't.issued_at';
                $columns = ['ticket_code' => 'Tiket', 'event_name' => 'Acara', 'attendee_name' => 'Peserta',
                    'attendee_email' => 'Email', 'ticket_name' => 'Tipe tiket', 'status' => 'Status', 'checkin_time' => 'Check-in'];
                break;
            default:
                $query = $this->model->bookings()->where('b.status', 'paid')
                    ->select('(SELECT SUM(i.quantity) FROM booking_items AS i WHERE i.booking_id = b.id) AS quantity', false);
                $date = 'b.booking_date';
                $columns = ['booking_code' => 'Pemesanan', 'event_name' => 'Acara', 'buyer' => 'Pemesan',
                    'booking_date' => 'Tanggal', 'quantity' => 'Jumlah', 'subtotal' => 'Subtotal (Rp)', 'admin_fee' => 'Biaya (Rp)', 'total_amount' => 'Total (Rp)'];
                break;
        }
        if ($event) {
            $query->where('e.id', $event);
        }
        $query->where($date . ' >=', $from)->where($date . ' <', date('Y-m-d', strtotime($to . ' +1 day')));
        $query->orderBy(in_array($type, ['revenue', 'categories'], true) ? 'revenue' : $date, 'DESC');
        $rows = [];
        foreach ($query->get($limit)->getResultArray() as $row) {
            $entry = [];
            foreach ($columns as $key => $label) {
                $value = $row[$key] ?? '';
                if (in_array($key, ['status', 'payment_status'], true) && $value !== '') {
                    $value = status_label($value);
                } elseif ($key === 'payment_method') {
                    $value = PaymentChannels::label($row['gateway_channel'] ?? $row['checkout_channel'] ?? $value);
                } elseif (in_array($key, ['orders', 'revenue', 'sold', 'quantity', 'amount', 'subtotal', 'admin_fee', 'total_amount'], true)) {
                    $value = (int) $value;
                }
                $entry[] = $value;
            }
            $rows[] = $entry;
        }
        return ['columns' => array_values($columns), 'rows' => $rows];
    }
}
