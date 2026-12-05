<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;

final class ManagementModel
{
    public function __construct(private readonly BaseConnection $db, private readonly array $actor)
    {
    }

    public function scope(BaseBuilder $query, ?string $scope = null): BaseBuilder
    {
        $role = $scope ?? $this->actor['role'];
        if ($role === 'organizer') {
            $query->where('e.organizer_id', $this->actor['id']);
        } elseif ($role === 'officer') {
            $query->join('event_officers AS access', 'access.event_id = e.id')->where('access.officer_id', $this->actor['id']);
        }
        return $query;
    }

    public function events(): BaseBuilder
    {
        return $this->scope($this->db->table('events AS e')->select('e.*, c.category_name, u.name AS organizer')
            ->join('event_categories AS c', 'c.id = e.category_id')->join('users AS u', 'u.id = e.organizer_id'));
    }

    public function bookings(bool $selectDetails = true): BaseBuilder
    {
        $query = $this->scope($this->db->table('bookings AS b')
            ->join('events AS e', 'e.id = b.event_id')->join('users AS u', 'u.id = b.user_id'));
        return $selectDetails ? $query->select('b.*, e.event_name, u.name AS buyer') : $query;
    }

    public function payments(): BaseBuilder
    {
        return $this->scope($this->db->table('payments AS p')->select('p.*, b.booking_code, e.event_name')
            ->join('bookings AS b', 'b.id = p.booking_id')->join('events AS e', 'e.id = b.event_id'));
    }

    public function tickets(): BaseBuilder
    {
        return $this->scope($this->db->table('e_tickets AS t')->select('t.ticket_code, t.attendee_name, t.attendee_email,
            t.status, t.issued_at, e.event_name, c.ticket_name, b.booking_code, s.checkin_time')
            ->join('booking_items AS i', 'i.id = t.booking_item_id')->join('bookings AS b', 'b.id = i.booking_id')
            ->join('events AS e', 'e.id = b.event_id')->join('ticket_categories AS c', 'c.id = i.ticket_category_id')
            ->join('check_ins AS s', 's.e_ticket_id = t.id', 'left'));
    }

    public function stock(): BaseBuilder
    {
        return $this->scope($this->db->table('ticket_categories AS c')->join('events AS e', 'e.id = c.event_id'));
    }
}
