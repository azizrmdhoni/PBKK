<?php

namespace App\Models;

use CodeIgniter\Model;

final class OrderModel extends Model
{
    protected $table = 'bookings';
    protected $returnType = 'array';

    public function customer(int $user): self
    {
        return $this->select('bookings.*, events.event_name, events.slug, events.event_date, events.venue, events.poster,
            c.ticket_name, i.quantity')
            ->join('events', 'events.id = bookings.event_id')
            ->join('booking_items AS i', 'i.booking_id = bookings.id')
            ->join('ticket_categories AS c', 'c.id = i.ticket_category_id')
            ->where('bookings.user_id', $user)->orderBy('bookings.id', 'DESC');
    }

    public function tickets(int $user, bool $newestFirst = true)
    {
        $query = $this->ticketRows()->where('b.user_id', $user);
        return $newestFirst ? $query->orderBy('t.id', 'DESC') : $query;
    }

    public function ticketRows()
    {
        return $this->db->table('e_tickets AS t')
            ->select('t.*, b.booking_code, e.event_name, e.event_date, e.start_time, e.venue, e.address, e.poster, c.ticket_name')
            ->join('booking_items AS i', 'i.id = t.booking_item_id')->join('bookings AS b', 'b.id = i.booking_id')
            ->join('events AS e', 'e.id = b.event_id')->join('ticket_categories AS c', 'c.id = i.ticket_category_id');
    }
}
