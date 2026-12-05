<?php

namespace App\Commands;

use App\Services\PaymentChannels;
use App\Services\PaymentService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Throwable;

final class ProductionCheck extends BaseCommand
{
    protected $group = 'Tiketin';
    protected $name = 'tiketin:production-check';
    protected $description = 'Periksa konfigurasi lokal sebelum mengaktifkan pembayaran produksi.';

    public function run(array $params): int
    {
        $problems = [];
        $app = config('App');
        $publicHost = parse_url($app->baseURL, PHP_URL_HOST);
        if (ENVIRONMENT !== 'production' || filter_var(env('tiketin.demo', false), FILTER_VALIDATE_BOOL)) {
            $problems[] = 'Gunakan CI_ENVIRONMENT production dengan tiketin.demo false.';
        }
        if (parse_url($app->baseURL, PHP_URL_SCHEME) !== 'https' || !$publicHost
            || $publicHost === 'localhost' || str_ends_with($publicHost, '.example')
            || (filter_var($publicHost, FILTER_VALIDATE_IP) && !filter_var($publicHost, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE))
            || !$app->forceGlobalSecureRequests || !config('Cookie')->secure) {
            $problems[] = 'Atur domain HTTPS publik, pengalihan HTTPS, dan cookie Secure.';
        }
        if (PaymentService::mode() !== 'midtrans' || filter_var(env('tiketin.midtransSandbox', true), FILTER_VALIDATE_BOOL)
            || trim((string) env('tiketin.midtransKey', '')) === '') {
            $problems[] = 'Atur Midtrans Production dan Server Key merchant.';
        }
        if (array_diff(PaymentChannels::configured(), array_keys(PaymentChannels::available()))) {
            $problems[] = 'Daftar kanal Midtrans memuat metode yang tidak dikenal.';
        }
        $email = config('Email');
        if ($email->protocol !== 'smtp' || $email->SMTPHost === '' || !filter_var($email->fromEmail, FILTER_VALIDATE_EMAIL)) {
            $problems[] = 'Atur host SMTP dan alamat pengirim e-tiket.';
        }
        try {
            $db = db_connect();
            if ($db->DBDriver !== 'MySQLi' || !$db->fieldExists('gateway_checked_at', 'payments')
                || !$db->fieldExists('email_sent_at', 'e_tickets')) {
                $problems[] = 'Gunakan MySQL/MariaDB dan jalankan migrasi terbaru.';
            }
        } catch (Throwable $exception) {
            $problems[] = 'Koneksi database atau skema belum tersedia.';
        }
        foreach ($problems as $problem) {
            CLI::error($problem);
        }
        if ($problems) {
            return EXIT_ERROR;
        }
        CLI::write('Konfigurasi lokal lulus. Uji kanal, webhook, dan pengiriman email pada lingkungan staging.');
        return EXIT_SUCCESS;
    }
}
