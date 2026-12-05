<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Services\DocumentService;
use App\Services\PaymentChannels;
use App\Services\PaymentService;
use App\Services\TicketMailService;
use DomainException;
use Throwable;

final class CustomerController extends BaseController
{
    public function dashboard(): string
    {
        $user = (int) $this->account()['id'];
        $this->bookingService()->expire(user: $user);
        $orders = (new OrderModel())->customer($user)->findAll(4);
        $pending = (new OrderModel())->customer($user)->where('bookings.status', 'pending')->first();
        $orderCounts = array_column($this->db->table('bookings')->select('status, COUNT(*) AS total', false)
            ->where('user_id', $user)->groupBy('status')->get()->getResultArray(), 'total', 'status');
        $nextTicket = (new OrderModel())->tickets($user, newestFirst: false)->where('t.status', 'valid')
            ->where('e.event_date >=', date('Y-m-d'))->orderBy('e.event_date')->orderBy('e.start_time')->get(1)->getRowArray();
        return view('customer_dashboard', [
            'title' => 'Ringkasan', 'panel' => true, 'pending' => $pending, 'orders' => $orders,
            'nextTicket' => $nextTicket, 'orderCounts' => $orderCounts,
        ]);
    }

    public function bookings(): string
    {
        $user = (int) $this->account()['id'];
        $this->bookingService()->expire(user: $user);
        $model = new OrderModel();
        $orders = $model->customer($user)->paginate(12);
        return view('customer', ['title' => 'Pemesanan saya', 'panel' => true, 'mode' => 'orders', 'orders' => $orders, 'pager' => $model->pager]);
    }

    public function checkout(int $id)
    {
        $ticket = $this->db->table('ticket_categories')->where('id', $id)->get()->getRowArray();
        $event = $ticket ? $this->db->table('events')->where(['id' => $ticket['event_id'], 'status' => 'published'])->get()->getRowArray() : null;
        if (!$event) {
            $this->notFound();
        }
        $this->bookingService()->expire((int) $event['id']);
        $ticket = $this->db->table('ticket_categories')->where('id', $id)->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        $max = min($ticket['max_per_order'], $ticket['quota'] - $ticket['reserved_qty'] - $ticket['sold_qty']);
        if ($max < 1 || $ticket['status'] !== 'active' || $ticket['sale_start'] > $now || $ticket['sale_end'] <= $now
            || $event['event_date'] . ' ' . $event['start_time'] <= $now) {
            return redirect()->to(site_url('events/' . $event['slug']))->with('error', 'Tiket ini tidak tersedia untuk dipesan.');
        }
        $fee = $ticket['price'] > 0 ? max(0, (int) env('tiketin.adminFee', 5000)) : 0;
        return view('checkout', ['title' => 'Checkout', 'account' => $this->account()] + compact('ticket', 'event', 'max', 'fee') + ['requestId' => bin2hex(random_bytes(16))]);
    }

    public function reserve()
    {
        $event = (int) $this->input('event_id');
        $category = (int) $this->input('ticket_id');
        $requestId = $this->input('request_id');
        if (!preg_match('/\A[a-f0-9]{32}\z/', $requestId)) {
            return redirect()->back()->with('error', 'Muat ulang halaman checkout dan coba kembali.');
        }
        $names = $this->request->getPost('attendee_name');
        $emails = $this->request->getPost('attendee_email');
        if (!is_array($names) || !is_array($emails) || count($names) < 1 || count($names) > 20
            || array_keys($names) !== array_keys($emails)) {
            return redirect()->back()->with('error', 'Isi data setiap peserta.');
        }
        $attendees = [];
        foreach ($names as $index => $value) {
            $name = is_string($value) ? trim($value) : '';
            $email = is_string($emails[$index]) ? trim($emails[$index]) : '';
            if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return redirect()->back()->with('error', 'Nama dan email setiap peserta harus valid.');
            }
            $attendees[] = compact('name', 'email');
        }
        try {
            $code = $this->bookingService()->reserve((int) $this->account()['id'], $event, $category, $attendees, $requestId);
            $this->audit('booking', 'Membuat pesanan ' . $code);
        } catch (DomainException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }
        return redirect()->to(site_url('customer/bookings/' . $code));
    }

    public function booking(string $code)
    {
        $user = (int) $this->account()['id'];
        $this->bookingService()->expire(user: $user);
        $booking = $this->order($code);
        $payments = $this->db->table('payments')->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->get()->getResultArray();
        $returnedReference = $this->query('order_id');
        if ($returnedReference !== '' && $booking['status'] === 'pending' && PaymentService::mode() === 'midtrans') {
            foreach ($payments as $payment) {
                if ($payment['payment_reference'] === $returnedReference && $payment['payment_method'] === 'midtrans'
                    && $payment['payment_status'] === 'pending') {
                    // The browser return only triggers a server-to-server status check.
                    return $this->refreshPayment($code);
                }
            }
        }
        $tickets = (new OrderModel())->tickets($user)->where('b.id', $booking['id'])->get()->getResultArray();
        return view('booking', ['title' => 'Detail pemesanan', 'panel' => true, 'booking' => $booking, 'payments' => $payments, 'tickets' => $tickets,
            'mode' => PaymentService::mode(), 'deadline' => strtotime($booking['expired_at']),
            'channels' => PaymentChannels::available(),
            'gatewayReady' => trim((string) env('tiketin.midtransKey', '')) !== '']);
    }

    public function receipt(string $code)
    {
        $booking = $this->order($code);
        if ($booking['status'] !== 'paid') {
            $this->notFound();
        }
        $payment = $this->db->table('payments')->where(['booking_id' => $booking['id'], 'payment_status' => 'paid'])
            ->get()->getRowArray();
        $buyer = $this->account();
        $document = (new DocumentService())->pdf(view('receipt_pdf', compact('booking', 'payment', 'buyer')));
        return $this->response->download('bukti-' . $code . '.pdf', $document, true);
    }

    public function pay()
    {
        $booking = $this->order($this->input('booking_code'));
        $path = site_url('customer/bookings/' . $booking['booking_code']);
        try {
            $payment = (new PaymentService($this->db))->start($booking, $this->account(), $this->input('channel'));
            if ($payment['checkout_url']) {
                return redirect()->to($payment['checkout_url']);
            }
            return redirect()->to($path)->with('success', 'Tagihan siap dibayar.');
        } catch (DomainException $exception) {
            return redirect()->to($path)->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            log_message('error', 'Checkout gateway gagal untuk {code}.', ['code' => $booking['booking_code']]);
            return redirect()->to($path)->with('error', 'Layanan pembayaran sedang tidak tersedia. Coba lagi sebelum batas waktu.');
        }
    }

    public function refreshPayment(string $code)
    {
        $booking = $this->order($code);
        $path = site_url('customer/bookings/' . $code);
        $payment = $this->db->table('payments')->where([
            'booking_id' => $booking['id'], 'payment_method' => 'midtrans', 'payment_status' => 'pending',
        ])->orderBy('id', 'DESC')->get()->getRowArray();
        if (!$payment || ($payment['gateway_checked_at'] && strtotime($payment['gateway_checked_at']) > time() - 8)) {
            return redirect()->to($path);
        }
        try {
            $status = (new PaymentService($this->db))->refresh($payment);
            return match ($status) {
                'paid' => redirect()->to($path)->with('success', 'Pembayaran terkonfirmasi. E-tiket sudah tersedia.'),
                'pending' => redirect()->to($path)->with('notice', 'Pembayaran masih menunggu konfirmasi dari Midtrans.'),
                'review' => redirect()->to($path)->with('notice', 'Pembayaran tercatat dan sedang ditinjau.'),
                default => redirect()->to($path),
            };
        } catch (Throwable $exception) {
            log_message('error', 'Pemeriksaan status pembayaran gagal untuk {code}.', ['code' => $code]);
            return redirect()->to($path)->with('error', 'Status Midtrans belum dapat diperiksa. Coba kembali beberapa saat lagi.');
        }
    }

    public function cancel(string $code)
    {
        $booking = $this->order($code);
        $activeGateway = $this->db->table('payments')->where(['booking_id' => $booking['id'],
            'payment_method' => 'midtrans', 'payment_status' => 'pending'])->countAllResults();
        if ($activeGateway) {
            return redirect()->back()->with('error', 'Selesaikan pembayaran di halaman penyedia atau tunggu sampai kedaluwarsa.');
        }
        $closed = $this->bookingService()->close((int) $booking['id'], 'cancelled', (int) $this->account()['id']);
        return redirect()->to(site_url('customer/bookings/' . $code))->with($closed ? 'success' : 'error',
            $closed ? 'Pemesanan dibatalkan.' : 'Pemesanan tidak dapat dibatalkan.');
    }

    public function demoPayment()
    {
        if (PaymentService::mode() !== 'demo' || !filter_var(env('tiketin.demo', false), FILTER_VALIDATE_BOOL)) {
            $this->notFound();
        }
        $booking = $this->order($this->input('booking_code'));
        $payment = $this->db->table('payments')->where(['booking_id' => $booking['id'], 'payment_method' => 'demo',
            'payment_status' => 'pending'])->get()->getRowArray();
        if (!$payment || $booking['expired_at'] <= date('Y-m-d H:i:s')) {
            return redirect()->back()->with('error', 'Buat tagihan aktif terlebih dahulu.');
        }
        $status = (new PaymentService($this->db))->manual($payment, 'paid', (int) $this->account()['id']);
        return redirect()->to(site_url('customer/bookings/' . $booking['booking_code']))->with(
            $status === 'paid' ? 'success' : 'error', $status === 'paid' ? 'Pembayaran simulasi berhasil. E-tiket sudah terbit.' : 'Pembayaran perlu diperiksa.');
    }

    public function webhook()
    {
        $body = $this->request->getBody();
        if (strlen($body) > 32768) {
            return $this->response->setStatusCode(413)->setJSON(['error' => 'Payload terlalu besar.']);
        }
        try {
            $status = (new PaymentService($this->db))->webhook($body, $this->request->getHeaderLine('X-Tiketin-Signature'));
            return $this->response->setJSON(['payment_status' => $status]);
        } catch (DomainException $exception) {
            return $this->response->setStatusCode(400)->setJSON(['error' => $exception->getMessage()]);
        } catch (Throwable $exception) {
            log_message('error', 'Pemrosesan webhook pembayaran gagal.');
            return $this->response->setStatusCode(503)->setJSON(['error' => 'Coba lagi nanti.']);
        }
    }

    public function tickets(): string
    {
        $tickets = (new OrderModel())->tickets((int) $this->account()['id'])->get()->getResultArray();
        return view('customer', ['title' => 'Tiket saya', 'panel' => true, 'mode' => 'tickets', 'tickets' => $tickets]);
    }

    public function ticket(string $code): string
    {
        $ticket = $this->issued($code);
        return view('ticket', ['title' => 'E-tiket ' . $ticket['ticket_code'], 'panel' => true, 'ticket' => $ticket,
            'qr' => (new DocumentService())->ticketQr($ticket)]);
    }

    public function ticketPdf(string $code)
    {
        $ticket = $this->issued($code);
        return $this->response->download($ticket['ticket_code'] . '.pdf', (new DocumentService())->ticketPdf($ticket), true);
    }

    public function emailTicket(string $code)
    {
        $ticket = $this->issued($code);
        if ($ticket['status'] === 'cancelled') {
            return redirect()->back()->with('error', 'Tiket ini telah dibatalkan.');
        }
        if (!service('throttler')->check('tiketin-email-' . $this->account()['id'], 3, 300)) {
            return redirect()->back()->with('error', 'Terlalu banyak percobaan mengirim email.');
        }
        $sent = (new TicketMailService($this->db))->send($ticket);
        return redirect()->back()->with($sent ? 'success' : 'error',
            $sent ? 'E-tiket dikirim ke email peserta.' : 'Email gagal dikirim. Unduh PDF dari halaman ini.');
    }

    private function order(string $code): array
    {
        $order = (new OrderModel())->customer((int) $this->account()['id'])->where('booking_code', $code)->first();
        return $order ?: $this->notFound();
    }

    private function issued(string $code): array
    {
        $ticket = (new OrderModel())->tickets((int) $this->account()['id'])->where('t.ticket_code', $code)->get()->getRowArray();
        return $ticket ?: $this->notFound();
    }
}
