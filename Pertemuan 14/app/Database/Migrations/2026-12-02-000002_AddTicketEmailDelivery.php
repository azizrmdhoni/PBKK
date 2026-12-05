<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddTicketEmailDelivery extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('e_tickets', [
            'email_attempt_at' => ['type' => 'DATETIME', 'null' => true],
            'email_sent_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('e_tickets', ['email_attempt_at', 'email_sent_at']);
    }
}
