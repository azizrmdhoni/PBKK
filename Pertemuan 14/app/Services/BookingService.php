<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;
use Throwable;

final class BookingService
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function inTransaction(callable $action): mixed
    {
        $this->db->transBegin();
        try {
            $result = $action();
            if (!$this->db->transStatus() || !$this->db->transCommit()) {
                throw new RuntimeException('Transaksi database gagal.');
            }
            return $result;
        } catch (Throwable $exception) {
            $this->db->transRollback();
            $this->db->resetTransStatus();
            throw $exception;
        }
    }

    // A write acquires the row lock before reads, including on the local SQLite demo.
    public function lock(string $table, int $id): void
    {
        $this->db->table($table)->where('id', $id)->set('id', 'id', false)->update();
    }

    public function reserve(int $user, int $event, int $category, array $attendees, ?string $requestId = null): string
    {
        $this->expire($event);
        return $this->inTransaction(function () use ($user, $event, $category, $attendees, $requestId) {
            $this->lock('events', $event);
            $key = $requestId === null ? bin2hex(random_bytes(16)) : $requestId;
            $code = 'TK-' . strtoupper(substr(hash('sha256', $user . ':' . $event . ':' . $category . ':' . $key), 0, 16));
            $existing = $this->db->table('bookings')->where(['booking_code' => $code, 'user_id' => $user, 'event_id' => $event])->countAllResults();
            if ($existing) {
                return $code;
            }
            $now = date('Y-m-d H:i:s');
            $eventRow = $this->db->table('events')->where('id', $event)->get()->getRowArray();
            $ticket = $this->db->table('ticket_categories')->where(['id' => $category, 'event_id' => $event])->get()->getRowArray();
            $quantity = count($attendees);
            if (!$eventRow || $eventRow['status'] !== 'published' || $eventRow['event_date'] . ' ' . $eventRow['start_time'] <= $now
                || !$ticket || $ticket['status'] !== 'active' || $ticket['sale_start'] > $now || $ticket['sale_end'] <= $now) {
                throw new DomainException('Penjualan tiket ini sedang ditutup.');
            }
            if ($quantity < 1 || $quantity > $ticket['max_per_order']) {
                throw new DomainException('Jumlah tiket melebihi batas per pesanan.');
            }
            if ($quantity > $ticket['quota'] - $ticket['reserved_qty'] - $ticket['sold_qty']) {
                throw new DomainException('Stok tiket tidak mencukupi. Pilih jumlah yang lebih kecil.');
            }

            $deadline = date('Y-m-d H:i:s', time() + 60 * max(1, min(60, (int) env('tiketin.reservationMinutes', 15))));
            $subtotal = (int) $ticket['price'] * $quantity;
            $fee = $subtotal > 0 ? max(0, (int) env('tiketin.adminFee', 5000)) : 0;
            $this->adjustStock($category, $quantity);
            $this->db->table('bookings')->insert([
                'booking_code' => $code, 'user_id' => $user, 'event_id' => $event, 'booking_date' => $now,
                'subtotal' => $subtotal, 'admin_fee' => $fee, 'total_amount' => $subtotal + $fee,
                'status' => 'pending', 'expired_at' => min($deadline, $ticket['sale_end'], $eventRow['event_date'] . ' ' . $eventRow['start_time']),
            ]);
            $booking = (int) $this->db->insertID();
            $this->db->table('booking_items')->insert([
                'booking_id' => $booking, 'ticket_category_id' => $category, 'quantity' => $quantity,
                'unit_price' => $ticket['price'], 'subtotal' => $subtotal,
                'attendees' => json_encode($attendees, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);
            if ($subtotal === 0) {
                $this->finish($booking);
            }
            return $code;
        });
    }

    public function expire(?int $event = null, ?int $user = null): int
    {
        $pending = $this->db->table('bookings')->select('id')->where('status', 'pending')
            ->where('expired_at <=', date('Y-m-d H:i:s'));
        if ($event !== null) {
            $pending->where('event_id', $event);
        }
        if ($user !== null) {
            $pending->where('user_id', $user);
        }
        $count = 0;
        foreach ($pending->get()->getResultArray() as $row) {
            $count += (int) $this->close((int) $row['id'], 'expired');
        }
        return $count;
    }

    public function close(int $booking, string $status, ?int $user = null): bool
    {
        $subject = $this->db->table('bookings')->where('id', $booking)->get()->getRowArray();
        if (!$subject || ($user !== null && (int) $subject['user_id'] !== $user)) {
            return false;
        }
        return $this->inTransaction(function () use ($subject, $booking, $status) {
            $this->lock('events', (int) $subject['event_id']);
            $current = $this->db->table('bookings')->where('id', $booking)->get()->getRowArray();
            if ($current['status'] !== 'pending' || ($status === 'expired' && $current['expired_at'] > date('Y-m-d H:i:s'))) {
                return false;
            }
            $hasGateway = $this->db->table('payments')->where([
                'booking_id' => $booking, 'payment_method' => 'midtrans', 'payment_status' => 'pending',
            ])->countAllResults() > 0;
            // Give the gateway time to confirm a payment made near the deadline.
            if ($hasGateway && ($status === 'cancelled' || strtotime($current['expired_at']) > time() - 900)) {
                return false;
            }
            $this->db->table('bookings')->where('id', $booking)->update(['status' => $status]);
            foreach ($this->items($booking) as $item) {
                $this->adjustStock((int) $item['ticket_category_id'], -(int) $item['quantity']);
            }
            $this->db->table('payments')->where(['booking_id' => $booking, 'payment_status' => 'pending'])
                ->update(['payment_status' => $status === 'expired' ? 'expired' : 'failed']);
            return true;
        });
    }

    // Called inside the same transaction that verifies the payment or reserves a free order.
    public function finish(int $booking): void
    {
        $this->db->table('bookings')->where('id', $booking)->update(['status' => 'paid']);
        foreach ($this->items($booking) as $item) {
            $quantity = (int) $item['quantity'];
            $this->adjustStock((int) $item['ticket_category_id'], -$quantity, $quantity);
            foreach (json_decode($item['attendees'], true, 512, JSON_THROW_ON_ERROR) as $attendee) {
                $this->db->table('e_tickets')->insert([
                    'booking_item_id' => $item['id'], 'ticket_code' => 'ET-' . strtoupper(bin2hex(random_bytes(8))),
                    'attendee_name' => $attendee['name'], 'attendee_email' => $attendee['email'],
                    'qr_token' => bin2hex(random_bytes(32)), 'status' => 'valid', 'issued_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    private function items(int $booking): array
    {
        return $this->db->table('booking_items')->where('booking_id', $booking)->get()->getResultArray();
    }

    private function adjustStock(int $category, int $reserved, int $sold = 0): void
    {
        $this->db->table('ticket_categories')->where('id', $category)
            ->set('reserved_qty', 'reserved_qty + (' . $reserved . ')', false)
            ->set('sold_qty', 'sold_qty + (' . $sold . ')', false)->update();
    }
}
