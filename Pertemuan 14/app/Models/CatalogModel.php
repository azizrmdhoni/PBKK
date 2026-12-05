<?php

namespace App\Models;

use CodeIgniter\Model;

final class CatalogModel extends Model
{
    protected $table = 'events';
    protected $returnType = 'array';

    public function published(string $query = '', int $category = 0, string $city = '', string $sort = 'date')
    {
        $now = date('Y-m-d H:i:s');
        $this->select('events.*, event_categories.category_name, event_categories.icon, users.name AS organizer')
            ->select('MIN(CASE WHEN t.sale_start <= ' . $this->db->escape($now) . ' AND t.sale_end > ' . $this->db->escape($now)
                . ' AND t.quota > t.reserved_qty + t.sold_qty THEN t.price END) AS price, COALESCE(SUM(t.sold_qty),0) AS sold', false)
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->join('ticket_categories AS t', "t.event_id = events.id AND t.status = 'active'", 'left')
            ->where('events.status', 'published')->where('events.event_date >=', date('Y-m-d'))
            ->groupBy('events.id, event_categories.category_name, event_categories.icon, users.name');
        if ($query !== '') {
            $this->groupStart()->like('events.event_name', $query)->orLike('events.city', $query)
                ->orLike('events.venue', $query)->groupEnd();
        }
        if ($category > 0) {
            $this->where('events.category_id', $category);
        }
        if ($city !== '') {
            $this->where('events.city', $city);
        }
        if ($sort === 'latest') {
            $this->orderBy('events.created_at', 'DESC');
        } elseif ($sort === 'popular') {
            $this->orderBy('sold', 'DESC');
        }
        return $this->orderBy('events.event_date')->orderBy('events.id');
    }
}
