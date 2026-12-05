<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateTicketing extends Migration
{
    public function up(): void
    {
        $this->table('roles', ['role_name' => 'VARCHAR(24)'], ['role_name']);
        $this->table('users', [
            'role_id' => 'INT', 'name' => 'VARCHAR(120)', 'email' => 'VARCHAR(190)',
            'password' => 'VARCHAR(255)', 'phone' => 'VARCHAR(32) NULL',
            'status' => 'VARCHAR(16)', 'created_at' => 'DATETIME',
        ], ['email'], ['role_id' => 'roles']);
        $this->table('event_categories', ['category_name' => 'VARCHAR(90)', 'icon' => 'VARCHAR(30)'], ['category_name']);
        $this->table('events', [
            'organizer_id' => 'INT', 'category_id' => 'INT', 'event_name' => 'VARCHAR(160)',
            'slug' => 'VARCHAR(190)', 'description' => 'TEXT', 'poster' => 'VARCHAR(250) NULL',
            'event_date' => 'DATE', 'start_time' => 'TIME', 'end_time' => 'TIME',
            'venue' => 'VARCHAR(140)', 'address' => 'VARCHAR(240)', 'city' => 'VARCHAR(90)',
            'status' => 'VARCHAR(16)', 'created_at' => 'DATETIME', 'updated_at' => 'DATETIME',
        ], ['slug'], ['organizer_id' => 'users', 'category_id' => 'event_categories'], [['status', 'event_date']]);
        $this->table('ticket_categories', [
            'event_id' => 'INT', 'ticket_name' => 'VARCHAR(100)', 'price' => 'BIGINT',
            'quota' => 'INT', 'reserved_qty' => 'INT DEFAULT 0', 'sold_qty' => 'INT DEFAULT 0',
            'max_per_order' => 'INT', 'sale_start' => 'DATETIME', 'sale_end' => 'DATETIME', 'status' => 'VARCHAR(16)',
        ], [['event_id', 'ticket_name']], ['event_id' => 'events']);
        $this->table('bookings', [
            'booking_code' => 'VARCHAR(28)', 'user_id' => 'INT', 'event_id' => 'INT',
            'booking_date' => 'DATETIME', 'subtotal' => 'BIGINT', 'admin_fee' => 'BIGINT',
            'discount' => 'BIGINT DEFAULT 0', 'total_amount' => 'BIGINT',
            'status' => 'VARCHAR(16)', 'expired_at' => 'DATETIME',
        ], ['booking_code'], ['user_id' => 'users', 'event_id' => 'events'], [['status', 'expired_at']]);
        $this->table('booking_items', [
            'booking_id' => 'INT', 'ticket_category_id' => 'INT', 'quantity' => 'INT',
            'unit_price' => 'BIGINT', 'subtotal' => 'BIGINT', 'attendees' => 'TEXT',
        ], [], ['booking_id' => 'bookings', 'ticket_category_id' => 'ticket_categories']);
        $this->table('payments', [
            'booking_id' => 'INT', 'payment_reference' => 'VARCHAR(48)', 'payment_method' => 'VARCHAR(25)',
            'amount' => 'BIGINT', 'payment_status' => 'VARCHAR(16)', 'paid_at' => 'DATETIME NULL',
            'created_at' => 'DATETIME', 'checkout_url' => 'VARCHAR(500) NULL',
        ], ['payment_reference'], ['booking_id' => 'bookings']);
        $this->table('e_tickets', [
            'booking_item_id' => 'INT', 'ticket_code' => 'VARCHAR(36)', 'attendee_name' => 'VARCHAR(120)',
            'attendee_email' => 'VARCHAR(190)', 'qr_token' => 'VARCHAR(64)',
            'status' => 'VARCHAR(16)', 'issued_at' => 'DATETIME',
        ], ['ticket_code', 'qr_token'], ['booking_item_id' => 'booking_items']);
        $this->table('check_ins', [
            'e_ticket_id' => 'INT', 'officer_id' => 'INT', 'checkin_time' => 'DATETIME', 'status' => 'VARCHAR(16)',
        ], ['e_ticket_id'], ['e_ticket_id' => 'e_tickets', 'officer_id' => 'users']);
        $this->table('payment_logs', [
            'payment_id' => 'INT NULL', 'gateway_event_id' => 'VARCHAR(96)', 'payload' => 'TEXT',
            'signature_valid' => 'INT', 'processed_at' => 'DATETIME',
        ], ['gateway_event_id'], ['payment_id' => 'payments']);
        $this->table('activity_logs', [
            'user_id' => 'INT', 'activity' => 'VARCHAR(64)', 'description' => 'VARCHAR(240)',
            'ip_address' => 'VARCHAR(45) NULL', 'created_at' => 'DATETIME',
        ], [], ['user_id' => 'users']);
        $this->table('event_officers', ['event_id' => 'INT', 'officer_id' => 'INT', 'assigned_at' => 'DATETIME'],
            [['event_id', 'officer_id']], ['event_id' => 'events', 'officer_id' => 'users']);
        $this->table('password_resets', [
            'user_id' => 'INT', 'token_hash' => 'VARCHAR(64)', 'expires_at' => 'DATETIME',
        ], ['user_id', 'token_hash'], ['user_id' => 'users']);
    }

    private function table(string $name, array $fields, array $unique = [], array $relations = [], array $indexes = []): void
    {
        $this->forge->addField(['id' => ['type' => 'INT', 'auto_increment' => true]]);
        foreach ($fields as $field => $definition) {
            $this->forge->addField($field . ' ' . $definition . (str_ends_with($definition, ' NULL') ? '' : ' NOT NULL'));
        }
        $this->forge->addKey('id', true);
        foreach ($unique as $key) {
            $this->forge->addUniqueKey($key);
        }
        foreach ($relations as $field => $parent) {
            if (!in_array($field, $unique, true)) {
                $this->forge->addKey($field);
            }
            $this->forge->addForeignKey($field, $parent, 'id');
        }
        foreach ($indexes as $index) {
            $this->forge->addKey($index);
        }
        $this->forge->createTable($name);
    }

    public function down(): void
    {
        foreach (['password_resets', 'event_officers', 'activity_logs', 'payment_logs', 'check_ins', 'e_tickets',
            'payments', 'booking_items', 'bookings', 'ticket_categories', 'events', 'event_categories', 'users', 'roles'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
