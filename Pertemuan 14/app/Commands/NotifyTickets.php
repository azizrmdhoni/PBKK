<?php

namespace App\Commands;

use App\Services\TicketMailService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class NotifyTickets extends BaseCommand
{
    protected $group = 'Tiketin';
    protected $name = 'tiketin:notify';
    protected $description = 'Kirim PDF e-tiket yang belum dikirim melalui email.';

    public function run(array $params): void
    {
        helper('tiketin');
        $mailer = new TicketMailService(db_connect());
        if (!$mailer->enabled()) {
            CLI::write('Alamat pengirim email Tiketin belum dikonfigurasi.');
            return;
        }
        CLI::write($mailer->deliverPending() . ' e-tiket dikirim.');
    }
}
