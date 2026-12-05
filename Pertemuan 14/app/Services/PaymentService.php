<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use RuntimeException;

final class PaymentService
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public static function mode(): string
    {
        $mode = (string) env('tiketin.paymentMode', 'midtrans');
        return match ($mode) {
            'midtrans' => 'midtrans',
            'demo' => ENVIRONMENT !== 'production' && filter_var(env('tiketin.demo', false), FILTER_VALIDATE_BOOL) ? 'demo' : 'midtrans',
            'manual' => 'manual',
            default => 'midtrans',
        };
    }

    public function start(array $booking, array $customer, string $channel = ''): array
    {
        $mode = self::mode();
        $channels = PaymentChannels::available();
        if ($mode === 'midtrans' && trim((string) env('tiketin.midtransKey', '')) === '') {
            throw new DomainException('Pembayaran online belum tersedia. Hubungi penyelenggara.');
        }
        if ($mode === 'midtrans' && $channel !== '' && !isset($channels[$channel])) {
            throw new DomainException('Metode pembayaran tersebut tidak tersedia.');
        }
        $service = new BookingService($this->db);
        $payment = $service->inTransaction(function () use ($service, $booking, $mode, $channel, $channels) {
            $service->lock('events', (int) $booking['event_id']);
            $current = $this->db->table('bookings')->where('id', $booking['id'])->get()->getRowArray();
            if ($current['status'] !== 'pending' || $current['expired_at'] <= date('Y-m-d H:i:s')) {
                throw new DomainException('Pemesanan ini tidak dapat dibayar.');
            }
            if ($this->db->table('payments')->where(['booking_id' => $current['id'], 'payment_status' => 'review'])->countAllResults()) {
                throw new DomainException('Pembayaran sedang ditinjau. Hubungi penyelenggara sebelum membayar lagi.');
            }
            $existing = $this->db->table('payments')->where(['booking_id' => $current['id'], 'payment_status' => 'pending'])
                ->orderBy('id', 'DESC')->get()->getRowArray();
            if ($existing) {
                return $existing;
            }
            if ($mode === 'midtrans') {
                $this->expiry($current);
                if ($channels && $channel === '') {
                    throw new DomainException('Pilih metode pembayaran.');
                }
            }
            $data = [
                'booking_id' => $current['id'], 'payment_reference' => 'PAY-' . strtoupper(bin2hex(random_bytes(10))),
                'payment_method' => $mode, 'amount' => $current['total_amount'],
                'payment_status' => 'pending', 'created_at' => date('Y-m-d H:i:s'), 'checkout_url' => null,
                'checkout_channel' => $mode === 'midtrans' && $channel !== '' ? $channel : null,
            ];
            $this->db->table('payments')->insert($data);
            $data['id'] = $this->db->insertID();
            return $data;
        });

        if ($payment['payment_method'] !== 'midtrans' || $payment['checkout_url']) {
            return $payment;
        }

        $host = $this->midtransHost('app');
        $request = [
            'transaction_details' => ['order_id' => $payment['payment_reference'], 'gross_amount' => (int) $payment['amount']],
            'customer_details' => ['first_name' => mb_substr($customer['name'], 0, 50), 'email' => $customer['email']],
            'callbacks' => ['finish' => site_url('customer/bookings/' . $booking['booking_code'])],
            'expiry' => $this->expiry($booking),
            'credit_card' => ['secure' => true],
        ];
        if ($payment['checkout_channel']) {
            $request['enabled_payments'] = [$payment['checkout_channel']];
        }
        $result = $this->midtrans('POST', $host . '/snap/v1/transactions', $request);
        $url = (string) ($result['redirect_url'] ?? '');
        if (!str_starts_with($url, $host . '/')) {
            // A concurrent request may already have obtained the checkout URL for this reference.
            $url = (string) $this->db->table('payments')->where('id', $payment['id'])->get()->getRow('checkout_url');
            if (!str_starts_with($url, $host . '/')) {
                if (in_array($result['_httpStatus'], [400, 401, 403], true)) {
                    $this->db->table('payments')->where(['id' => $payment['id'], 'payment_status' => 'pending', 'checkout_url' => null])
                        ->update(['payment_status' => 'failed']);
                    throw new DomainException('Midtrans menolak pembuatan tagihan. Coba metode lain atau hubungi penyelenggara.');
                }
                throw new RuntimeException('Layanan pembayaran belum mengembalikan tautan checkout.');
            }
        }
        $this->db->table('payments')->where('id', $payment['id'])->update(['checkout_url' => $url]);
        $payment['checkout_url'] = $url;
        return $payment;
    }

    private function expiry(array $booking): array
    {
        $created = strtotime($booking['booking_date']);
        $duration = intdiv(strtotime($booking['expired_at']) - $created, 60);
        if ($duration < 5 || $created + $duration * 60 - time() < 20) {
            throw new DomainException('Waktu pembayaran melalui Midtrans hampir habis.');
        }
        return ['start_time' => date('Y-m-d H:i:s O', $created), 'unit' => 'minutes', 'duration' => $duration];
    }

    public function manual(array $payment, string $status, int $actor): string
    {
        if ($payment['payment_method'] === 'demo' && self::mode() !== 'demo') {
            throw new DomainException('Tagihan pengujian tidak dapat diverifikasi di lingkungan ini.');
        }
        if (!in_array($payment['payment_method'], ['manual', 'demo'], true)) {
            throw new DomainException('Pembayaran gateway diverifikasi langsung oleh penyedia.');
        }
        return $this->apply($payment, $status, 'manual-' . $payment['id'] . '-' . $status, ['verified_by' => $actor]);
    }

    public function webhook(string $raw, string $signature): string
    {
        $notification = json_decode($raw, true, 32);
        if (!is_array($notification)) {
            throw new DomainException('Payload tidak valid.');
        }
        $mode = self::mode();
        if ($mode === 'manual') {
            throw new DomainException('Webhook tidak aktif pada metode pembayaran manual.');
        }
        $midtrans = $mode === 'midtrans';
        $ref = $notification[$midtrans ? 'order_id' : 'reference'] ?? '';
        if (!is_string($ref) || !preg_match('/\APAY-[A-F0-9]{20}\z/', $ref)) {
            throw new DomainException('Referensi tidak valid.');
        }
        $key = (string) env($midtrans ? 'tiketin.midtransKey' : 'tiketin.webhookSecret', '');
        if ($midtrans) {
            foreach (['gross_amount', 'status_code', 'signature_key'] as $field) {
                if (!is_string($notification[$field] ?? null)) {
                    throw new DomainException('Data notifikasi tidak lengkap.');
                }
            }
            $expected = hash('sha512', $ref . $notification['status_code'] . $notification['gross_amount'] . $key);
            $signature = $notification['signature_key'];
        } else {
            $expected = hash_hmac('sha256', $raw, $key);
        }
        if ($key === '' || (!$midtrans && strlen($key) < 32) || !hash_equals($expected, $signature)) {
            $this->logInvalid($ref, $raw);
            throw new DomainException('Tanda tangan pembayaran tidak valid.');
        }
        $payment = $this->db->table('payments')->where('payment_reference', $ref)->get()->getRowArray();
        if (!$payment || $payment['payment_method'] !== ($midtrans ? 'midtrans' : 'demo')) {
            throw new DomainException('Pembayaran tidak ditemukan.');
        }
        if ($midtrans) {
            return $this->refresh($payment, is_string($notification['transaction_id'] ?? null) ? $notification['transaction_id'] : null, true);
        }
        $status = $notification['status'] ?? '';
        $amount = $notification['amount'] ?? null;
        if (!in_array($status, ['paid', 'pending', 'failed', 'expired', 'refunded', 'review'], true)
            || (!is_int($amount) && !is_string($amount)) || !preg_match('/\A\d{1,12}(?:\.00)?\z/', (string) $amount)
            || (int) $amount !== (int) $payment['amount']) {
            throw new DomainException('Status atau nominal pembayaran tidak sesuai.');
        }
        return $this->apply($payment, $status, hash('sha256', $ref . '|' . $raw), ['state' => $status, 'amount' => $amount]);
    }

    public function reconcilePending(): array
    {
        $cutoff = date('Y-m-d H:i:s', time() - 60);
        $rows = $this->db->table('payments')->where(['payment_method' => 'midtrans', 'payment_status' => 'pending'])
            ->groupStart()->where('gateway_checked_at', null)->orWhere('gateway_checked_at <', $cutoff)->groupEnd()
            ->orderBy('gateway_checked_at')->orderBy('id')->get(25)->getResultArray();
        $result = ['checked' => 0, 'errors' => 0];
        foreach ($rows as $payment) {
            $this->db->table('payments')->where(['id' => $payment['id'], 'payment_status' => 'pending'])
                ->groupStart()->where('gateway_checked_at', null)->orWhere('gateway_checked_at <', $cutoff)->groupEnd()
                ->update(['gateway_checked_at' => date('Y-m-d H:i:s')]);
            if (!$this->db->affectedRows()) {
                continue;
            }
            try {
                $this->refresh($payment);
                $result['checked']++;
            } catch (\Throwable $exception) {
                log_message('error', 'Rekonsiliasi Midtrans gagal untuk {reference}.', ['reference' => $payment['payment_reference']]);
                $result['errors']++;
            }
        }
        return $result;
    }

    public function refresh(array $payment, ?string $transactionId = null, bool $fromWebhook = false): string
    {
        $ref = $payment['payment_reference'];
        $transactionId ??= $payment['gateway_transaction_id'] ?? null;
        $identifier = $transactionId && preg_match('/\A[A-Za-z0-9_-]{1,96}\z/', $transactionId) ? $transactionId : $ref;
        $this->db->table('payments')->where('id', $payment['id'])->update(['gateway_checked_at' => date('Y-m-d H:i:s')]);
        $verified = $this->midtrans('GET', $this->midtransHost('api') . '/v2/' . rawurlencode($identifier) . '/status');
        if (!$fromWebhook && (string) ($verified['status_code'] ?? '') === '404') {
            return $payment['payment_status'];
        }
        if (($verified['order_id'] ?? '') !== $ref || !is_string($verified['transaction_status'] ?? null)) {
            throw new RuntimeException('Status Midtrans belum dapat dikonfirmasi.');
        }
        $amount = $verified['gross_amount'] ?? '';
        if ((!is_int($amount) && !is_string($amount)) || !preg_match('/\A\d{1,12}(?:\.00)?\z/', (string) $amount)
            || (int) $amount !== (int) $payment['amount'] || ($verified['currency'] ?? 'IDR') !== 'IDR') {
            throw new DomainException('Nominal pembayaran Midtrans tidak sesuai.');
        }
        $state = $verified['transaction_status'];
        $status = match ($state) {
            'settlement' => 'paid',
            'capture' => ($verified['fraud_status'] ?? '') === 'accept' ? 'paid' : 'pending',
            'deny', 'cancel', 'failure' => 'failed',
            'expire' => 'expired',
            'refund' => 'refunded',
            'partial_refund' => 'review',
            default => 'pending',
        };
        $providerId = mb_substr((string) ($verified['transaction_id'] ?? ''), 0, 96) ?: null;
        $channel = mb_substr((string) ($verified['payment_type'] ?? ''), 0, 48) ?: null;
        $timestamp = $state === 'capture' ? ($verified['transaction_time'] ?? null) : ($verified['settlement_time'] ?? null);
        $paidAt = is_string($timestamp) && strtotime($timestamp) !== false ? date('Y-m-d H:i:s', strtotime($timestamp)) : null;
        $event = hash('sha256', $ref . '|' . $providerId . '|' . $state . '|' . $status);
        return $this->apply($payment, $status, $event, [
            'state' => $state, 'transaction' => $providerId, 'channel' => $channel, 'amount' => $amount, 'paid_at' => $paidAt,
        ]);
    }

    private function apply(array $payment, string $status, string $event, array $details): string
    {
        $service = new BookingService($this->db);
        $booking = $this->db->table('bookings')->where('id', $payment['booking_id'])->get()->getRowArray();
        return $service->inTransaction(function () use ($service, $booking, $payment, $status, $event, $details) {
            $service->lock('events', (int) $booking['event_id']);
            $current = $this->db->table('bookings')->where('id', $booking['id'])->get()->getRowArray();
            $fresh = $this->db->table('payments')->where('id', $payment['id'])->get()->getRowArray();
            if ($this->db->table('payment_logs')->where('gateway_event_id', $event)->countAllResults()) {
                return $fresh['payment_status'];
            }
            $now = date('Y-m-d H:i:s');
            $next = $fresh['payment_status'];
            $update = $payment['payment_method'] === 'midtrans' ? [
                'gateway_transaction_id' => $details['transaction'] ?? $fresh['gateway_transaction_id'],
                'gateway_channel' => $details['channel'] ?? $fresh['gateway_channel'],
            ] : [];
            if ($status === 'paid' && $next !== 'paid' && $next !== 'refunded') {
                $confirmedAt = $details['paid_at'] ?? $now;
                if ($current['status'] === 'pending' && $confirmedAt >= $current['booking_date']
                    && $confirmedAt <= $current['expired_at'] && $next === 'pending') {
                    $service->finish((int) $current['id']);
                    $next = 'paid';
                } else {
                    $next = 'review';
                }
                $update['paid_at'] = $fresh['paid_at'] ?? $confirmedAt;
            } elseif (($status === 'refunded' || ($details['state'] ?? '') === 'cancel') && $next === 'paid' && $current['status'] === 'paid') {
                $this->db->table('bookings')->where('id', $current['id'])->update(['status' => 'refunded']);
                $items = $this->db->table('booking_items')->select('id')->where('booking_id', $current['id'])->get()->getResultArray();
                $this->db->table('e_tickets')->whereIn('booking_item_id', array_column($items, 'id'))->update(['status' => 'cancelled']);
                $next = 'refunded';
            } elseif ($status === 'refunded' && $next === 'review') {
                $next = 'refunded';
            } elseif (in_array($status, ['failed', 'expired'], true) && $next === 'pending') {
                $next = $status;
            }
            $this->db->table('payments')->where('id', $fresh['id'])->update($update + ['payment_status' => $next]);
            $this->db->table('payment_logs')->insert([
                'payment_id' => $fresh['id'], 'gateway_event_id' => $event, 'signature_valid' => 1,
                'payload' => json_encode($details, JSON_THROW_ON_ERROR), 'processed_at' => $now,
            ]);
            return $next;
        });
    }

    private function logInvalid(string $ref, string $raw): void
    {
        $payment = $this->db->table('payments')->where('payment_reference', $ref)->get()->getRowArray();
        if (!$payment) {
            return;
        }
        $id = 'invalid-' . hash('sha256', $raw);
        $this->db->table('payment_logs')->ignore(true)->insert([
            'payment_id' => $payment['id'], 'gateway_event_id' => $id, 'signature_valid' => 0,
            'payload' => json_encode(['reference' => $ref]), 'processed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function midtransHost(string $subdomain): string
    {
        $sandbox = filter_var(env('tiketin.midtransSandbox', true), FILTER_VALIDATE_BOOL) ? '.sandbox' : '';
        return "https://{$subdomain}{$sandbox}.midtrans.com";
    }

    private function midtrans(string $method, string $url, ?array $body = null): array
    {
        $key = (string) env('tiketin.midtransKey', '');
        if ($key === '') {
            throw new RuntimeException('Kunci server Midtrans belum diatur.');
        }
        $options = ['headers' => ['Accept' => 'application/json'], 'auth' => [$key, ''], 'timeout' => 10,
            'connect_timeout' => 4, 'http_errors' => false];
        if ($body !== null) {
            $options['json'] = $body;
        }
        $response = service('curlrequest')->request($method, $url, $options);
        $data = json_decode($response->getBody(), true);
        return ['_httpStatus' => $response->getStatusCode()] + (is_array($data) ? $data : []);
    }
}
