<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;

final class CheckInService
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function admit(int $event, int $officer, string $token): array
    {
        $transaction = new BookingService($this->db);
        return $transaction->inTransaction(function () use ($transaction, $event, $officer, $token) {
            $transaction->lock('events', $event);
            $occasion = $this->db->table('events')->where(['id' => $event, 'status' => 'published'])->get()->getRowArray();
            $staff = $this->db->table('users u')->select('r.role_name')->join('roles r', 'r.id = u.role_id')
                ->where(['u.id' => $officer, 'u.status' => 'active'])->get()->getRow('role_name');
            $allowed = $occasion && match ($staff) {
                'admin' => true,
                'organizer' => (int) $occasion['organizer_id'] === $officer,
                'officer' => $this->db->table('event_officers')->where(['event_id' => $event, 'officer_id' => $officer])->countAllResults() > 0,
                default => false,
            };
            if (!$allowed) {
                throw new DomainException('Anda tidak memiliki akses check-in untuk acara ini.');
            }
            $ticket = $this->db->table('e_tickets AS t')->select('t.*, b.status AS booking_status, c.ticket_name')
                ->join('booking_items AS i', 'i.id = t.booking_item_id')->join('bookings AS b', 'b.id = i.booking_id')
                ->join('ticket_categories AS c', 'c.id = i.ticket_category_id')
                ->where('b.event_id', $event)
                ->groupStart()->where('t.qr_token', strtolower($token))->orWhere('t.ticket_code', strtoupper($token))->groupEnd()
                ->get()->getRowArray();
            if (!$ticket || $ticket['booking_status'] !== 'paid' || !in_array($ticket['status'], ['valid', 'used'], true)) {
                throw new DomainException('Tiket tidak valid untuk acara ini.');
            }
            if ($ticket['status'] === 'used') {
                $checkedAt = $this->db->table('check_ins')->where('e_ticket_id', $ticket['id'])->get()->getRow('checkin_time');
                throw new DomainException('Tiket sudah digunakan untuk check-in' . ($checkedAt ? ' pukul ' . substr($checkedAt, 11, 5) . ' WIB.' : '.'));
            }
            if (!filter_var(env('tiketin.demo', false), FILTER_VALIDATE_BOOL) || ENVIRONMENT === 'production') {
                $opens = strtotime($occasion['event_date'] . ' ' . $occasion['start_time']) - 60 * max(0, (int) env('tiketin.checkinOpensMinutes', 120));
                $closes = strtotime($occasion['event_date'] . ' ' . $occasion['end_time']) + 60 * max(0, (int) env('tiketin.checkinClosesMinutes', 60));
                if (time() < $opens || time() > $closes) {
                    throw new DomainException('Check-in tersedia dari ' . date('d/m H:i', $opens) . ' sampai ' . date('d/m H:i', $closes) . ' WIB.');
                }
            }
            $time = date('Y-m-d H:i:s');
            $this->db->table('e_tickets')->where('id', $ticket['id'])->update(['status' => 'used']);
            $this->db->table('check_ins')->insert(['e_ticket_id' => $ticket['id'], 'officer_id' => $officer,
                'checkin_time' => $time, 'status' => 'accepted']);
            return ['name' => $ticket['attendee_name'], 'category' => $ticket['ticket_name'], 'time' => $time,
                'code' => $ticket['ticket_code']];
        });
    }
}
