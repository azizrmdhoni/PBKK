<?php

namespace App\Controllers;

use App\Services\BookingService;
use CodeIgniter\Controller;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['url', 'form', 'tiketin'];
    protected BaseConnection $db;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->db = db_connect();
    }

    protected function account(): array
    {
        return session('account') ?? [];
    }

    protected function input(string $key): string
    {
        $value = $this->request->getPost($key);
        return is_scalar($value) ? trim((string) $value) : '';
    }

    protected function query(string $key, string $default = ''): string
    {
        $value = $this->request->getGet($key);
        return is_string($value) ? trim($value) : $default;
    }

    protected function bookingService(): BookingService
    {
        return new BookingService($this->db);
    }

    protected function notFound(): never
    {
        throw PageNotFoundException::forPageNotFound();
    }

    protected function audit(string $activity, string $description): void
    {
        $this->db->table('activity_logs')->insert([
            'user_id' => $this->account()['id'], 'activity' => $activity, 'description' => $description,
            'ip_address' => $this->request->getIPAddress(), 'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
