<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bastırma listesi: gönderim yapılmayacak adresler. Kaldırma satırı silmez, `lifted_at` doldurur. */
    public function up(): void
    {
        Schema::create('comms_suppressions', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 10);
            $table->char('address_hash', 64);
            $table->text('address_encrypted');
            $table->string('reason', 20);
            $table->foreignId('source_message_id')->nullable()->constrained('comms_outbound_messages')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('lifted_at')->nullable();
            $table->foreignId('lifted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unique(['channel', 'address_hash', 'reason']);
            $table->index(['channel', 'address_hash', 'lifted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_suppressions');
    }
};
