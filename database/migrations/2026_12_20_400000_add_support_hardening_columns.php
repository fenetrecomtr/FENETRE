<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Destek sertleştirmesi:
     * - `sender_verified`: istekçinin kimliği kanıtlanmış mı? (ajan kaydı, ERP lisansı, hizalı e-posta kimlik doğrulaması).
     *   Mevcut kayıtlar için `true` kalır (eskiden de otomatik bağlanıyordu); yeni kayıtlar açıkça yazılır.
     * - `anonymized_at`: KVKK/GDPR anonimleştirmesinin yapıldığı an (işlem tekrarlansa da yinelenmez).
     * - `uid_validity`: IMAP klasörünün UIDVALIDITY değeri; değişirse `last_uid` geçersizdir ve sıfırlanır.
     */
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->boolean('sender_verified')->default(true)->after('requester_locale');
            $table->timestamp('anonymized_at')->nullable()->after('closed_at');
        });

        Schema::table('support_mailboxes', function (Blueprint $table) {
            $table->string('uid_validity', 32)->nullable()->after('last_uid');
        });
    }

    public function down(): void
    {
        Schema::table('support_mailboxes', function (Blueprint $table) {
            $table->dropColumn('uid_validity');
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn(['sender_verified', 'anonymized_at']);
        });
    }
};
