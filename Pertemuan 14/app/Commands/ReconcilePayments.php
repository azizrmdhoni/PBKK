<?php

namespace App\Commands;

use App\Services\PaymentService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class ReconcilePayments extends BaseCommand
{
    protected $group = 'Tiketin';
    protected $name = 'tiketin:reconcile';
    protected $description = 'Periksa transaksi Midtrans yang menunggu konfirmasi.';

    public function run(array $params): void
    {
        if (PaymentService::mode() !== 'midtrans') {
            return;
        }
        $result = (new PaymentService(db_connect()))->reconcilePending();
        CLI::write($result['checked'] . ' transaksi diperiksa, ' . $result['errors'] . ' perlu dicoba ulang.');
    }
}
