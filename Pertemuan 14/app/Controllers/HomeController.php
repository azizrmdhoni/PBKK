<?php

namespace App\Controllers;

use App\Models\CatalogModel;

final class HomeController extends BaseController
{
    public function index(): string
    {
        $events = (new CatalogModel())->published()->findAll(5);
        $featured = (new CatalogModel())->published(sort: 'popular')->where('events.poster IS NOT NULL', null, false)->first();
        $latest = (new CatalogModel())->published(sort: 'latest')->findAll(9);
        $upcoming = array_slice(array_values(array_filter($events, static fn ($event) => $event['id'] !== ($featured['id'] ?? null))), 0, 4);
        $shown = array_column($upcoming, 'id');
        if ($featured) {
            $shown[] = $featured['id'];
        }
        $latest = array_values(array_filter($latest, static fn ($event) => !in_array($event['id'], $shown, true)));
        return view('catalog', [
            'title' => 'Temukan acara', 'home' => true, 'events' => $upcoming,
            'featured' => $featured, 'latest' => array_slice($latest, 0, 4),
            'categories' => $this->categories(), 'filters' => ['q' => '', 'category' => 0, 'city' => '', 'sort' => 'date'],
        ]);
    }

    public function catalog(): string
    {
        $filters = [
            'q' => mb_substr($this->query('q'), 0, 120), 'category' => max(0, (int) $this->query('category')),
            'city' => mb_substr($this->query('city'), 0, 90), 'sort' => $this->query('sort', 'date'),
        ];
        $model = new CatalogModel();
        $events = $model->published($filters['q'], $filters['category'], $filters['city'], $filters['sort'])->paginate(12);
        $cities = $this->db->table('events')->select('city')->distinct()->where('status', 'published')
            ->where('event_date >=', date('Y-m-d'))->orderBy('city')->get()->getResultArray();
        return view('catalog', [
            'title' => 'Jelajahi acara', 'home' => false, 'events' => $events, 'featured' => null,
            'categories' => $this->categories(), 'filters' => $filters, 'cities' => array_column($cities, 'city'),
            'pager' => $model->pager,
        ]);
    }

    public function event(string $slug): string
    {
        $event = (new CatalogModel())->published()->where('events.slug', $slug)->first();
        if (!$event) {
            $this->notFound();
        }
        $this->bookingService()->expire((int) $event['id']);
        $tickets = $this->db->table('ticket_categories')->where(['event_id' => $event['id'], 'status' => 'active'])
            ->orderBy('price')->get()->getResultArray();
        return view('event', ['title' => $event['event_name'], 'event' => $event, 'tickets' => $tickets]);
    }

    private function categories(): array
    {
        return $this->db->table('event_categories')->orderBy('id')->get()->getResultArray();
    }
}
