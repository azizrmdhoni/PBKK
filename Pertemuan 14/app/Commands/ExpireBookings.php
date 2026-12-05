<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class ExpireBookings extends BaseCommand
{
    protected $group = 'Tiketin';
    protected $name = 'tiketin:expire';
    protected $description = 'Kedaluwarsakan pemesanan dan kembalikan kuota tiket.';

    public function run(array $params): void
    {
        $count = (new BookingService(db_connect()))->expire();
        CLI::write($count . ' pemesanan kedaluwarsa.');
    }
}
