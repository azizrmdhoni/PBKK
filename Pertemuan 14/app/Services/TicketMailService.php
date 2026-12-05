<?php

namespace App\Services;

use App\Models\OrderModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

final class TicketMailService
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function enabled(): bool
    {
        return filter_var(config('Email')->fromEmail, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function send(array $ticket): bool
    {
        if (!$this->enabled() || $ticket['status'] === 'cancelled') {
            return false;
        }
        try {
            $email = service('email');
            $email->clear(true);
            $email->setTo($ticket['attendee_email']);
            $email->setSubject('E-tiket ' . $ticket['event_name']);
            $email->setMessage('E-tiket Anda terlampir. Siapkan QR untuk check-in.');
            $email->attach((new DocumentService())->ticketPdf($ticket), 'attachment', $ticket['ticket_code'] . '.pdf', 'application/pdf');
            if (!$email->send()) {
                return false;
            }
            $this->db->table('e_tickets')->where('id', $ticket['id'])->update(['email_sent_at' => date('Y-m-d H:i:s')]);
            return true;
        } catch (Throwable $exception) {
            log_message('warning', 'Email e-tiket {code} gagal dikirim.', ['code' => $ticket['ticket_code']]);
            return false;
        }
    }

    public function deliverPending(): int
    {
        if (!$this->enabled()) {
            return 0;
        }
        $retry = date('Y-m-d H:i:s', time() - 600);
        $eligible = static fn ($query) => $query->where('email_sent_at', null)->where('status !=', 'cancelled')
            ->groupStart()->where('email_attempt_at', null)->orWhere('email_attempt_at <', $retry)->groupEnd();
        $ids = $eligible($this->db->table('e_tickets'))->select('id')->orderBy('id')->get(20)->getResultArray();
        $sent = 0;
        foreach (array_column($ids, 'id') as $id) {
            $eligible($this->db->table('e_tickets'))->where('id', $id)->update(['email_attempt_at' => date('Y-m-d H:i:s')]);
            if (!$this->db->affectedRows()) {
                continue;
            }
            $ticket = (new OrderModel($this->db))->ticketRows()
                ->where(['t.id' => $id, 'b.status' => 'paid'])->get()->getRowArray();
            $sent += (int) ($ticket && $this->send($ticket));
        }
        return $sent;
    }
}
