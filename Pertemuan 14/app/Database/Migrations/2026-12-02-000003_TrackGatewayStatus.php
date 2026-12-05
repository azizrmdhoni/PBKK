<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class TrackGatewayStatus extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('payments', [
            'checkout_channel' => ['type' => 'VARCHAR', 'constraint' => 48, 'null' => true],
            'gateway_transaction_id' => ['type' => 'VARCHAR', 'constraint' => 96, 'null' => true],
            'gateway_channel' => ['type' => 'VARCHAR', 'constraint' => 48, 'null' => true],
            'gateway_checked_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey(['payment_method', 'payment_status', 'gateway_checked_at'], false, false, 'payment_reconcile');
        $this->forge->processIndexes('payments');
    }

    public function down(): void
    {
        $this->forge->dropKey('payments', 'payment_reconcile');
        $this->forge->dropColumn('payments', ['checkout_channel', 'gateway_transaction_id', 'gateway_channel', 'gateway_checked_at']);
    }
}
