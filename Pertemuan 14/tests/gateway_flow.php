<?php

// Run with php -d extension=sqlite3 tests/gateway_flow.php.
declare(strict_types=1);

use App\Database\Seeds\TiketinSeeder;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TicketPass;
use CodeIgniter\Boot;
use CodeIgniter\HTTP\Response;
use Config\Paths;
use Config\Services;

$root = dirname(__DIR__);
define('FCPATH', $root . '/public/');
define('ENVIRONMENT', 'development');

$file = 'gateway-qa-' . bin2hex(random_bytes(5)) . '.sqlite';
$key = 'local-qa-only-midtrans-key';
foreach ([
    'database.default.DBDriver' => 'SQLite3', 'database.default.database' => $file,
    'tiketin.demo' => 'true', 'tiketin.paymentMode' => 'midtrans', 'tiketin.midtransSandbox' => 'true',
    'tiketin.midtransChannels' => 'other_qris,bca_va,gopay', 'tiketin.midtransKey' => $key,
] as $name => $value) {
    $_ENV[$name] = $_SERVER[$name] = $value;
    putenv($name . '=' . $value);
}
require $root . '/app/Config/Paths.php';
$paths = new Paths();
require $paths->systemDirectory . '/Boot.php';
Boot::bootConsole($paths);
helper('url');
date_default_timezone_set('Asia/Jakarta');

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = db_connect();
try {
    expect(service('migrations')->latest(), 'Migration failed.');
    (new TiketinSeeder(config('Database'), $db))->run();
    $gateway = new class {
        public array $request = [];
        public array $reply = [];

        public function request(string $method, string $url, array $options): Response
        {
            $this->request = compact('method', 'url', 'options');
            $body = $method === 'POST' ? ['redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/local-test'] : $this->reply;
            return (new Response(config('App')))->setStatusCode(200)->setJSON($body);
        }
    };
    Services::injectMock('curlrequest', $gateway);
    $service = new PaymentService($db);
    $stock = new BookingService($db);
    $buyer = ['name' => 'Peserta Pembayaran', 'email' => 'test@example.test'];
    $code = $stock->reserve(4, 2, 3, [$buyer]);
    $booking = $db->table('bookings')->where('booking_code', $code)->get()->getRowArray();
    $payment = $service->start($booking, $buyer, 'other_qris');
    $ref = $payment['payment_reference'];

    expect($payment['checkout_channel'] === 'other_qris', 'Selected channel was not persisted.');
    expect($gateway->request['options']['json']['enabled_payments'] === ['other_qris'], 'QRIS must be passed to Snap.');
    expect($gateway->request['options']['json']['transaction_details']['gross_amount'] === (int) $booking['total_amount'], 'Gateway amount did not match the invoice.');
    expect($service->start($booking, $buyer, 'bca_va')['payment_reference'] === $ref, 'Retry creates a second charge.');
    expect($db->table('e_tickets')->countAllResults() === 0, 'Ticket was issued before payment confirmation.');

    $time = time();
    $db->table('bookings')->where('id', $booking['id'])->update([
        'booking_date' => date('Y-m-d H:i:s', $time - 900), 'expired_at' => date('Y-m-d H:i:s', $time - 60),
    ]);
    expect($stock->expire() === 0, 'Gateway settlement grace period did not preserve the reservation.');
    $amount = (string) $booking['total_amount'] . '.00';
    $gateway->reply = ['order_id' => $ref, 'transaction_id' => 'tx-1', 'gross_amount' => $amount,
        'currency' => 'IDR', 'payment_type' => 'qris', 'transaction_status' => 'settlement',
        'settlement_time' => date('Y-m-d H:i:s', $time - 120)];
    $notification = ['order_id' => $ref, 'signature_key' => 'invalid', 'gross_amount' => $amount, 'status_code' => '200'];
    try {
        $service->webhook(json_encode($notification, JSON_THROW_ON_ERROR), '');
        throw new RuntimeException('An invalid webhook signature was accepted.');
    } catch (DomainException) {
        expect($db->table('e_tickets')->countAllResults() === 0, 'Invalid webhook issued a ticket.');
    }
    $notification['signature_key'] = hash('sha512', $ref . '200' . $amount . $key);
    $packet = json_encode($notification, JSON_THROW_ON_ERROR);
    $gateway->reply['gross_amount'] = '1.00';
    try {
        $service->webhook($packet, '');
        throw new RuntimeException('A mismatched gateway amount was accepted.');
    } catch (DomainException) {
        expect($db->table('e_tickets')->countAllResults() === 0, 'Mismatched amount issued a ticket.');
    }
    $gateway->reply['gross_amount'] = $amount;
    expect($service->reconcilePending()['checked'] === 0, 'A recently checked transaction should wait before being polled.');
    $db->table('payments')->where('id', $payment['id'])->update(['gateway_checked_at' => null]);
    expect($service->reconcilePending()['checked'] === 1, 'Missed webhook was not reconciled.');
    expect($service->webhook($packet, '') === 'paid', 'Repeated notification should return paid.');
    $tickets = $db->table('e_tickets')->get()->getResultArray();
    expect(count($tickets) === 1, 'Exactly one e-ticket should be issued.');
    $token = $tickets[0]['qr_token'];
    expect(TicketPass::read(TicketPass::encode($token)) === $token && TicketPass::read($token) === $token, 'QR payload is not backwards-compatible.');

    $gateway->reply['transaction_status'] = 'refund';
    expect($service->webhook($packet, '') === 'refunded', 'Refund did not update payment.');
    expect($db->table('e_tickets')->get()->getRow('status') === 'cancelled', 'Refunded ticket is still valid.');
    echo "PASS: Snap method, checkout retry, signature, amount, missed webhook, settlement grace, one ticket, compatible QR, refund.\n";
} finally {
    $db->close();
    if (is_file(WRITEPATH . $file)) {
        unlink(WRITEPATH . $file);
    }
}
