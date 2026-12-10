<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sütun listesi, aynı tablodaki başka bir indeksin sol öneki olan indeksler gereksizdir: MySQL sorguda ve yabancı
     * anahtar denetiminde bileşik indeksin sol önekini kullanır; yedek indeks yalnız yazma ve disk yükü getirir.
     * Her satır: tablo => [kaldırılacak sütun listesi => kapsayan bileşik indeksin sütunları].
     * Kapsayan indeks yoksa kaldırma yapılmaz (güvenli taraf).
     */
    private const REDUNDANT = [
        'support_tickets' => [
            [['status'], ['status', 'queue_id', 'assignee_id']],
            [['requester_email'], ['requester_email', 'status']],
        ],
        'orders' => [[['status'], ['status', 'expires_at']]],
        'payments' => [[['status'], ['status', 'created_at']]],
        'subscriptions' => [[['status'], ['status', 'current_period_end']]],
        'comms_outbound_messages' => [[['status'], ['status', 'created_at']]],
        'monitoring_incidents' => [[['status'], ['status', 'started_at']]],
        'notifications' => [[['notifiable_type', 'notifiable_id'], ['notifiable_type', 'notifiable_id', 'read_at', 'created_at']]],
        'tax_rates' => [[['country_code'], ['country_code', 'is_default', 'valid_from']]],
        'comms_contact_preferences' => [[['contact_type', 'contact_id'], ['contact_type', 'contact_id', 'category', 'channel']]],
        'comms_notification_rules' => [[['event', 'audience_type'], ['event', 'audience_type', 'audience_role', 'channel']]],
    ];

    public function up(): void
    {
        foreach (self::REDUNDANT as $table => $pairs) {
            foreach ($pairs as [$columns, $covering]) {
                if (Schema::hasIndex($table, $columns) && Schema::hasIndex($table, $covering)) {
                    Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                        $blueprint->dropIndex($columns);
                    });
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::REDUNDANT as $table => $pairs) {
            foreach ($pairs as [$columns]) {
                if (! Schema::hasIndex($table, $columns)) {
                    Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                        $blueprint->index($columns);
                    });
                }
            }
        }
    }
};
